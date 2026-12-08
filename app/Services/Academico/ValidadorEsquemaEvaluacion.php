<?php

namespace App\Services\Academico;

use App\Models\EvaluacionCurso;
use App\Models\OfertaCurso;
use Illuminate\Support\Collection;

class ValidadorEsquemaEvaluacion
{
    /** @return list<string> */
    public function errores(OfertaCurso $oferta, Collection $evaluaciones): array
    {
        $errores = [];

        if (
            $evaluaciones->contains(
                fn(EvaluacionCurso $evaluacion): bool =>
                    (float) $evaluacion->punteo_maximo <= 0
            )
        ) {
            $errores[] = 'Cada evaluación debe tener un punteo máximo mayor que cero.';
        }

        $diagnosticos = $evaluaciones->where(
            'tipo',
            EvaluacionCurso::TIPO_DIAGNOSTICO
        );

        if (
            $diagnosticos->contains(
                fn(EvaluacionCurso $evaluacion): bool =>
                    $this->aporteEnCentavos($evaluacion) !== 0
            )
        ) {
            $errores[] = 'Las evaluaciones de diagnóstico deben aportar cero puntos.';
        }

        $aportes = $evaluaciones
            ->where('tipo', '!=', EvaluacionCurso::TIPO_DIAGNOSTICO)
            ->mapWithKeys(fn(EvaluacionCurso $evaluacion): array => [
                "{$evaluacion->tipo}:{$evaluacion->numero}" =>
                    $this->aporteEnCentavos($evaluacion),
            ])
            ->sortKeys()
            ->all();

        $errorEsquema = match ($oferta->esquema_evaluacion) {
            'ordinario_dos_parciales' => $aportes === [
                'final:1' => 4000,
                'parcial:1' => 2000,
                'parcial:2' => 2000,
                'zona:1' => 1000,
                'zona:2' => 1000,
            ] ? null : 'El esquema ordinario requiere dos exámenes parciales '
                . 'de 20 puntos, dos zonas de 10 y un final de 40.',

            'ingles_americano' => $aportes === [
                'final:1' => 10000,
                'parcial:1' => 0,
                'parcial:2' => 0,
            ] ? null : 'Inglés Americano requiere dos parciales con aporte cero '
                . 'y un final de 100 puntos.',

            'fisico_deportivo' => $this->esFisicoDeportivoValido($aportes)
                ? null
                : 'El esquema físico-deportivo requiere dos parciales que sumen '
                . '60 puntos y un final de 40, sin zona.',

            'octavo_pendiente' => 'La ponderación aplicable a esta oferta de octavo semestre '
                . 'está pendiente de confirmación.',

            default => 'Seleccioná un esquema de evaluación en la oferta.',
        };

        if ($errorEsquema !== null) {
            $errores[] = $errorEsquema;
        }

        return $errores;
    }

    private function aporteEnCentavos(EvaluacionCurso $evaluacion): int
    {
        return (int) round((float) $evaluacion->aporte_puntos * 100);
    }

    private function esFisicoDeportivoValido(array $aportes): bool
    {
        return array_keys($aportes) === ['final:1', 'parcial:1', 'parcial:2']
            && $aportes['final:1'] === 4000
            && $aportes['parcial:1'] > 0
            && $aportes['parcial:2'] > 0
            && ($aportes['parcial:1'] + $aportes['parcial:2']) === 6000;
    }
}
