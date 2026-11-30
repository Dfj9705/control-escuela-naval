<?php

namespace App\Services\Pafe;

use App\Models\IntentoPafe;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
class CalcularResultadoPafe
{
    public function calcular(IntentoPafe $intento): array
    {
        $intento->loadMissing(['versionBaremo', 'resultados.pruebaFisica']);

        $codigos = ['dominadas', 'abdominales', 'carrera_2_millas'];
        $resultados = $intento->resultados->keyBy(
            fn($resultado) => $resultado->pruebaFisica->codigo
        );

        if ($resultados->count() !== 3 || !$resultados->has($codigos)) {
            throw ValidationException::withMessages([
                'intento' => 'El intento debe tener las tres marcas para calcular la nota.',
            ]);
        }

        $escalas = $intento->versionBaremo->escalas()
            ->where('categoria', $intento->categoria_aplicada)
            ->where('edad', $intento->edad_cumplida)
            ->whereIn('prueba_fisica_pafe_id', $resultados->pluck('prueba_fisica_pafe_id'))
            ->orderBy('marca')
            ->get(['prueba_fisica_pafe_id', 'marca', 'puntaje'])
            ->groupBy('prueba_fisica_pafe_id');

        $puntajes = [];
        $excedentes = [];

        foreach ($codigos as $codigo) {
            $resultado = $resultados->get($codigo);
            $filas = $escalas->get($resultado->prueba_fisica_pafe_id, collect());
            $marca = $resultado->marca;
            $esCarrera = $codigo === 'carrera_2_millas';

            $filasDeCien = $filas->where('puntaje', 100);
            $referencia = $esCarrera
                ? $filasDeCien->max('marca')
                : $filasDeCien->min('marca');

            if ($referencia === null) {
                throw ValidationException::withMessages([
                    'intento' => "Falta la referencia de 100 puntos para {$codigo}.",
                ]);
            }

            $excedente = $esCarrera ? $referencia - $marca : $marca - $referencia;
            $excedentes[$codigo] = $esCarrera ? $excedente / 6 : $excedente;

            $exacta = $filas->firstWhere('marca', $marca);

            if ($exacta !== null) {
                $puntajes[$codigo] = $exacta->puntaje;
                continue;
            }

            if ($excedente > 0) {
                $puntajes[$codigo] = 100;
                continue;
            }

            $inferior = $filas->last(fn($fila) => $fila->marca < $marca);
            $superior = $filas->first(fn($fila) => $fila->marca > $marca);

            if (($esCarrera && $superior === null) || (!$esCarrera && $inferior === null)) {
                $puntajes[$codigo] = 0;
                continue;
            }

            if ($esCarrera && $inferior !== null && $superior !== null) {
                $proporcion = ($marca - $inferior->marca)
                    / ($superior->marca - $inferior->marca);

                $puntajes[$codigo] = $inferior->puntaje
                    + $proporcion * ($superior->puntaje - $inferior->puntaje);

                continue;
            }

            throw ValidationException::withMessages([
                'intento' => "La marca {$marca} de {$codigo} tiene un vacío en el baremo.",
            ]);
        }

        if (min($excedentes) > 0) {
            foreach ($excedentes as $codigo => $excedente) {
                $puntajes[$codigo] = 100 + $excedente;
            }
        }

        $minimo = min($puntajes);
        $aprobado = $minimo >= 60;
        $notaFinal = $aprobado ? array_sum($puntajes) / count($puntajes) : $minimo;

        return [
            'puntajes' => array_map(fn($puntaje) => round($puntaje, 4), $puntajes),
            'nota_final' => round($notaFinal, 4),
            'aprobado' => $aprobado,
        ];
    }

    public function calcularYGuardar(IntentoPafe $intento): IntentoPafe
    {
        return DB::transaction(function () use ($intento): IntentoPafe {
            $intento = IntentoPafe::query()
                ->lockForUpdate()
                ->findOrFail($intento->getKey());

            if ($intento->estado !== IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION) {
                throw ValidationException::withMessages([
                    'intento' => 'Solo se pueden calcular intentos pendientes de confirmación.',
                ]);
            }

            $calificacion = $this->calcular($intento);

            foreach ($intento->resultados as $resultado) {
                $codigo = $resultado->pruebaFisica->codigo;
                $resultado->puntaje = $calificacion['puntajes'][$codigo];
                $resultado->save();
            }

            $intento->nota_final = $calificacion['nota_final'];
            $intento->save();

            return $intento;
        });
    }
}
