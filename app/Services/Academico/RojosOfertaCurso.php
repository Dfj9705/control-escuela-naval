<?php

namespace App\Services\Academico;

use App\Models\ArrestoAcademico;
use App\Models\EvaluacionCurso;
use App\Models\OfertaCurso;

class RojosOfertaCurso
{
    public function obtener(OfertaCurso $oferta): array
    {
        if ($oferta->consolidado_aprobado_at === null) {
            return [];
        }

        $copia = $oferta->consolidado_aprobado ?? [];
        $evaluaciones = collect($copia['evaluaciones'] ?? []);

        $parciales = $evaluaciones
            ->where('tipo', EvaluacionCurso::TIPO_PARCIAL)
            ->sortBy('numero');

        $zonas = $evaluaciones
            ->where('tipo', EvaluacionCurso::TIPO_ZONA)
            ->keyBy('numero');

        $filas = [];

        foreach ($copia['resultados'] ?? [] as $resultado) {
            $inscripcionId = (int) $resultado['inscripcion_curso_id'];
            $punteos = $resultado['punteos'] ?? [];

            foreach ($parciales as $parcial) {
                $numero = (int) $parcial['numero'];
                $zona = $zonas->get($numero);
                $nota = $this->notaParcial($parcial, $zona, $punteos);

                if ($nota !== null && $nota < 70) {
                    $filas[] = [
                        'inscripcion_curso_id' => $inscripcionId,
                        'tipo_resultado' => ArrestoAcademico::TIPO_PARCIAL,
                        'numero_resultado' => $numero,
                        'resultado' => "Parcial {$numero}",
                        'nota_sobre_100' => $nota,
                        'dias_arresto' => 1,
                    ];
                }
            }

            $notaFinal = $resultado['nota_final'] ?? null;

            if (is_numeric($notaFinal) && (float) $notaFinal < 70) {
                $filas[] = [
                    'inscripcion_curso_id' => $inscripcionId,
                    'tipo_resultado' => ArrestoAcademico::TIPO_FINAL_CURSO,
                    'numero_resultado' => 1,
                    'resultado' => 'Nota final del curso',
                    'nota_sobre_100' => (float) $notaFinal,
                    'dias_arresto' => 2,
                ];
            }
        }

        return $filas;
    }

    private function notaParcial(array $parcial, ?array $zona, array $punteos): ?float
    {
        $examen = $this->proporcion($parcial, $punteos);

        if ($examen === null) {
            return null;
        }

        if ($zona === null) {
            return round($examen * 100, 2);
        }

        $trabajos = $this->proporcion($zona, $punteos);
        $aporteExamen = (float) $parcial['aporte_puntos'];
        $aporteZona = (float) $zona['aporte_puntos'];
        $aporteTotal = $aporteExamen + $aporteZona;

        if ($trabajos === null || $aporteTotal <= 0) {
            return null;
        }

        return round(
            (($examen * $aporteExamen + $trabajos * $aporteZona) / $aporteTotal) * 100,
            2,
        );
    }

    private function proporcion(array $evaluacion, array $punteos): ?float
    {
        $punteo = $punteos[$evaluacion['id']] ?? null;
        $maximo = (float) $evaluacion['punteo_maximo'];

        if (!is_numeric($punteo) || $maximo <= 0 || $punteo < 0 || $punteo > $maximo) {
            return null;
        }

        return (float) $punteo / $maximo;
    }
}
