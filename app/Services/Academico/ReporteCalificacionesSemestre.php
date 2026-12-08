<?php

namespace App\Services\Academico;

use App\Models\AsignacionSemestre;
use App\Models\EvaluacionCurso;
use App\Models\InscripcionCurso;
use App\Models\OfertaCurso;
use Illuminate\Database\Eloquent\Builder;

class ReporteCalificacionesSemestre
{
    public const NOTA_FINAL = 'nota_final_aprobada';

    private function ofertas(int $periodoId, int $semestreId): Builder
    {
        return OfertaCurso::query()
            ->where('periodo_academico_id', $periodoId)
            ->whereHas('pensumCurso', fn(Builder $query): Builder =>
                $query->where('semestre_id', $semestreId));
    }

    public function opciones(int $periodoId, int $semestreId): array
    {
        $tipos = [
            EvaluacionCurso::TIPO_DIAGNOSTICO => 'Diagnóstico',
            EvaluacionCurso::TIPO_PARCIAL => 'Examen parcial',
            EvaluacionCurso::TIPO_ZONA => 'Zona',
            EvaluacionCurso::TIPO_FINAL => 'Examen final',
        ];

        $opciones = EvaluacionCurso::query()
            ->whereIn(
                'oferta_curso_id',
                $this->ofertas($periodoId, $semestreId)->select('id'),
            )
            ->whereIn('tipo', array_keys($tipos))
            ->select(['tipo', 'numero'])
            ->distinct()
            ->orderBy('numero')
            ->orderBy('tipo')
            ->get()
            ->mapWithKeys(fn(EvaluacionCurso $evaluacion): array => [
                "{$evaluacion->tipo}:{$evaluacion->numero}" =>
                    "{$tipos[$evaluacion->tipo]} {$evaluacion->numero}",
            ])
            ->all();

        return $opciones + [self::NOTA_FINAL => 'Nota final aprobada'];
    }

    public function generar(int $periodoId, int $semestreId, array $seleccion): array
    {
        $asignaciones = AsignacionSemestre::query()
            ->where('periodo_academico_id', $periodoId)
            ->where('semestre_id', $semestreId)
            ->with('cadete.persona')
            ->get()
            ->sortBy('cadete.persona.nombre_completo', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ofertas = $this->ofertas($periodoId, $semestreId)
            ->with(['pensumCurso.curso', 'evaluaciones'])
            ->get()
            ->keyBy('id');

        $cursos = $ofertas
            ->map(fn(OfertaCurso $oferta) => $oferta->pensumCurso->curso)
            ->unique('id')
            ->sortBy(fn($curso): string => $curso->codigo ?: $curso->nombre)
            ->values();

        $inscripciones = InscripcionCurso::query()
            ->whereIn('oferta_curso_id', $ofertas->modelKeys())
            ->whereIn('asignacion_semestre_id', $asignaciones->modelKeys())
            ->with('calificaciones')
            ->get()
            ->groupBy('asignacion_semestre_id');

        $opciones = $this->opciones($periodoId, $semestreId);
        $cuadros = [];

        foreach ($seleccion as $clave) {
            if (!isset($opciones[$clave])) {
                continue;
            }

            $filas = $asignaciones->map(function (AsignacionSemestre $asignacion) use ($clave, $cursos, $ofertas, $inscripciones, ): array {
                $porCurso = $inscripciones->get($asignacion->id, collect())
                    ->groupBy(fn(InscripcionCurso $inscripcion) =>
                        $ofertas[$inscripcion->oferta_curso_id]->pensumCurso->curso_id);

                $celdas = $cursos->mapWithKeys(function ($curso) use ($clave, $porCurso, $ofertas, ): array {
                    $inscripcionesCurso = $porCurso->get($curso->id, collect());

                    if ($inscripcionesCurso->count() > 1) {
                        return [$curso->id => 'Revisar'];
                    }

                    $inscripcion = $inscripcionesCurso->first();

                    return [
                        $curso->id => $inscripcion === null
                            ? '—'
                            : $this->valor(
                                $ofertas[$inscripcion->oferta_curso_id],
                                $inscripcion,
                                $clave,
                            ),
                    ];
                })->all();

                return [
                    'cadete' => $asignacion->cadete->persona->nombre_completo,
                    'celdas' => $celdas,
                ];
            })->all();

            $cuadros[] = ['titulo' => $opciones[$clave], 'filas' => $filas];
        }

        return [
            'columnas' => $cursos->map(fn($curso): array => [
                'id' => $curso->id,
                'codigo' => $curso->codigo ?: $curso->nombre,
                'nombre' => $curso->nombre,
            ])->all(),
            'cuadros' => $cuadros,
        ];
    }

    private function valor(
        OfertaCurso $oferta,
        InscripcionCurso $inscripcion,
        string $clave,
    ): string {
        if ($clave === self::NOTA_FINAL) {
            if ($oferta->consolidado_aprobado_at === null) {
                return 'Pend.';
            }

            $resultado = collect($oferta->consolidado_aprobado['resultados'] ?? [])
                ->first(fn(array $fila): bool =>
                    (int) $fila['inscripcion_curso_id'] === (int) $inscripcion->id);

            return $resultado['nota_final'] ?? 'Pend.';
        }

        [$tipo, $numero] = explode(':', $clave, 2);

        $evaluacion = $oferta->evaluaciones
            ->where('tipo', $tipo)
            ->where('numero', (int) $numero)
            ->first();

        if ($evaluacion === null) {
            return '—';
        }

        $nota = $inscripcion->calificaciones
            ->firstWhere('evaluacion_curso_id', $evaluacion->id);

        if ($nota === null) {
            return 'Pend.';
        }

        return (float) $evaluacion->punteo_maximo === 100.0
            ? $nota->punteo_obtenido
            : "{$nota->punteo_obtenido}/{$evaluacion->punteo_maximo}";
    }
}
