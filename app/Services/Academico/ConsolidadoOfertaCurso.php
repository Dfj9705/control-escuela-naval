<?php

namespace App\Services\Academico;

use App\Models\EvaluacionCurso;
use App\Models\InscripcionCurso;
use App\Models\OfertaCurso;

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
}
