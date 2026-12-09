<?php

namespace App\Services\Disciplina;

use App\Models\SancionDisciplinaria;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrarCumplimientoSancion
{
    public function registrar(
        int $sancionId,
        string $fecha,
        int $horas,
        User $usuario,
        ?string $observacion = null,
        bool $desdeJornada = false,
    ): ?string {
        abort_unless(
            $usuario->can('sanciones_disciplinarias.ver')
            && $usuario->can('sanciones_disciplinarias.registrar_cumplimiento'),
            403,
        );

        if ($horas < 1 || $fecha > today('America/Guatemala')->toDateString()) {
            return 'Ingresá al menos una hora y una fecha de cumplimiento válida.';
        }

        return DB::transaction(function () use ($sancionId, $fecha, $horas, $usuario, $observacion, $desdeJornada, ): ?string {
            $sancion = SancionDisciplinaria::query()
                ->lockForUpdate()
                ->findOrFail($sancionId);

            if (
                !$sancion->estaConfirmada()
                || !in_array($sancion->tipo_sancion, [
                    SancionDisciplinaria::TIPO_HORAS,
                    SancionDisciplinaria::TIPO_DEMERITOS,
                ], true)
            ) {
                return 'La sanción debe estar confirmada y ser de horas o deméritos.';
            }

            $saldo = $sancion->cantidad_aplicada
                - (int) $sancion->cumplimientos()->sum('horas_cumplidas');

            if ($horas > $saldo) {
                return 'Horas pendientes de la sanción: ' . max(0, $saldo) . '.';
            }

            if ($desdeJornada) {
                $programacion = $sancion->programacionesCumplimiento()
                    ->where('fecha_programada', $fecha)
                    ->first();

                if ($programacion === null) {
                    return 'La sanción no está programada para esta jornada.';
                }

                $acreditadas = (int) $sancion->cumplimientos()
                    ->where('fecha_cumplimiento', $fecha)
                    ->sum('horas_cumplidas');

                $disponibles = $programacion->horas_programadas - $acreditadas;

                if ($horas > $disponibles) {
                    return 'Horas programadas pendientes para esta jornada: '
                        . max(0, $disponibles) . '.';
                }
            }

            $sancion->cumplimientos()->create([
                'fecha_cumplimiento' => $fecha,
                'horas_cumplidas' => $horas,
                'registrado_por' => $usuario->getKey(),
                'observacion' => $observacion,
            ]);

            return null;
        });
    }
}
