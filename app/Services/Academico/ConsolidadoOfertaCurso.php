<?php

namespace App\Services\Academico;

use App\Models\EvaluacionCurso;
use App\Models\InscripcionCurso;
use App\Models\OfertaCurso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
class ConsolidadoOfertaCurso
{
    public function __construct(
        private ValidadorEsquemaEvaluacion $validador,
    ) {
    }

    public function preparar(OfertaCurso $oferta): array
    {
        $evaluaciones = $oferta->evaluaciones()
            ->orderBy('numero')
            ->orderBy('id')
            ->get();

        $inscripciones = $oferta->inscripciones()
            ->with(['asignacionSemestre.cadete.persona', 'calificaciones'])
            ->get()
            ->sortBy(
                'asignacionSemestre.cadete.persona.nombre_completo',
                SORT_NATURAL | SORT_FLAG_CASE,
            );

        $requeridas = $evaluaciones->where(
            'tipo',
            '!=',
            EvaluacionCurso::TIPO_DIAGNOSTICO,
        );

        $aporteTotalCentavos = $requeridas->sum(
            fn(EvaluacionCurso $evaluacion): int =>
                (int) round((float) $evaluacion->aporte_puntos * 100),
        );

        $ponderacionesCompletas = $aporteTotalCentavos === 10000;
        $erroresEsquema = $this->validador->errores($oferta, $evaluaciones);

        $consolidado = $inscripciones->mapWithKeys(
            function (InscripcionCurso $inscripcion) use ($requeridas, $ponderacionesCompletas, $erroresEsquema, ): array {
                $notas = $inscripcion->calificaciones->keyBy('evaluacion_curso_id');
                $acumulado = 0.0;
                $pendientes = [];
                $fueraDeRango = [];

                foreach ($requeridas as $evaluacion) {
                    $nota = $notas->get($evaluacion->id);

                    if ($nota === null) {
                        $pendientes[] = $evaluacion->nombre;
                        continue;
                    }

                    $punteo = (float) $nota->punteo_obtenido;
                    $maximo = (float) $evaluacion->punteo_maximo;

                    if ($maximo <= 0 || $punteo < 0 || $punteo > $maximo) {
                        $fueraDeRango[] = $evaluacion->nombre;
                        continue;
                    }

                    $acumulado += ($punteo / $maximo)
                        * (float) $evaluacion->aporte_puntos;
                }

                $completo = $pendientes === [] && $fueraDeRango === [];

                return [
                    $inscripcion->id => [
                        'acumulado' => $acumulado,
                        'pendientes' => $pendientes,
                        'fuera_de_rango' => $fueraDeRango,
                        'nota_preliminar' => $completo
                            && $ponderacionesCompletas
                            && $erroresEsquema === []
                            ? $acumulado
                            : null,
                    ],
                ];
            },
        );

        $listoParaAprobar = $inscripciones->isNotEmpty()
            && $consolidado->every(
                fn(array $fila): bool => $fila['nota_preliminar'] !== null,
            );

        return [
            'evaluaciones' => $evaluaciones,
            'inscripciones' => $inscripciones,
            'consolidado' => $consolidado,
            'aporteTotal' => $aporteTotalCentavos / 100,
            'ponderacionesCompletas' => $ponderacionesCompletas,
            'erroresEsquema' => $erroresEsquema,
            'listoParaAprobar' => $listoParaAprobar,
        ];
    }

    public function aprobar(OfertaCurso $oferta, User $usuario): ?string
    {
        abort_unless(
            $usuario->can('ofertas_curso.ver')
            && $usuario->can('consolidados_curso.revisar')
            && $usuario->can('consolidados_curso.aprobar'),
            403,
        );

        return DB::transaction(function () use ($oferta, $usuario): ?string {
            $oferta = OfertaCurso::query()
                ->lockForUpdate()
                ->findOrFail($oferta->getKey());

            if ($oferta->consolidado_aprobado_at !== null) {
                return 'Esta oferta ya tiene un consolidado aprobado.';
            }

            $revision = $this->preparar($oferta);

            if (!$revision['listoParaAprobar']) {
                return 'Revisá el esquema y completá las notas requeridas antes de aprobar.';
            }

            $oferta->forceFill([
                'consolidado_aprobado_at' => now(),
                'consolidado_aprobado_por' => $usuario->getKey(),
                'consolidado_aprobado' => [
                    'esquema' => $oferta->esquema_evaluacion,
                    'evaluaciones' => $revision['evaluaciones']
                        ->map(fn(EvaluacionCurso $evaluacion): array => [
                            'id' => $evaluacion->id,
                            'nombre' => $evaluacion->nombre,
                            'tipo' => $evaluacion->tipo,
                            'numero' => $evaluacion->numero,
                            'punteo_maximo' => $evaluacion->punteo_maximo,
                            'aporte_puntos' => $evaluacion->aporte_puntos,
                        ])
                        ->values()
                        ->all(),
                    'resultados' => $revision['inscripciones']
                        ->map(fn(InscripcionCurso $inscripcion): array => [
                            'inscripcion_curso_id' => $inscripcion->id,
                            'cadete_id' => $inscripcion->asignacionSemestre->cadete_id,
                            'nota_final' => number_format(
                                $revision['consolidado'][$inscripcion->id]['nota_preliminar'],
                                2,
                                '.',
                                '',
                            ),
                            'punteos' => $inscripcion->calificaciones
                                ->pluck('punteo_obtenido', 'evaluacion_curso_id')
                                ->all(),
                        ])
                        ->values()
                        ->all(),
                ],
            ])->save();

            return null;
        });
    }
}
