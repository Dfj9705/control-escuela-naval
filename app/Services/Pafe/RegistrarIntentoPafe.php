<?php

namespace App\Services\Pafe;

use App\Models\IntentoPafe;
use App\Models\ParticipacionPafe;
use App\Models\PruebaFisicaPafe;
use App\Models\User;
use App\Models\VersionBaremoPafe;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RegistrarIntentoPafe
{
    public function registrar(
        ParticipacionPafe $participacion,
        User $registradoPor,
        array $datos
    ): IntentoPafe {
        $datos = Validator::make($datos, [
            'fecha_efectiva' => ['required', 'date_format:Y-m-d'],
            'oficial_examinador_id' => ['required', 'integer', 'exists:oficiales,id'],
            'dominadas' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'abdominales' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'carrera_2_millas' => ['nullable', 'regex:/^\d{2}:[0-5]\d$/'],
            'observaciones' => ['nullable', 'string'],
        ])->validate();

        $marcas = [
            'dominadas' => $datos['dominadas'] ?? null,
            'abdominales' => $datos['abdominales'] ?? null,
            'carrera_2_millas' => null,
        ];

        if (isset($datos['carrera_2_millas'])) {
            [$minutos, $segundos] = explode(':', $datos['carrera_2_millas']);
            $marcas['carrera_2_millas'] = (int) $minutos * 60 + (int) $segundos;

            if ($marcas['carrera_2_millas'] === 0) {
                throw ValidationException::withMessages([
                    'carrera_2_millas' => 'El tiempo de carrera debe ser mayor que 00:00.',
                ]);
            }
        }

        $marcas = array_filter($marcas, fn($marca): bool => $marca !== null);

        return DB::transaction(function () use ($participacion, $registradoPor, $datos, $marcas): IntentoPafe {
            $participacion = ParticipacionPafe::query()
                ->lockForUpdate()
                ->findOrFail($participacion->getKey());

            $participacion->load('cadete.persona');

            if (
                $participacion->estado !== ParticipacionPafe::ESTADO_PENDIENTE
                || $participacion->intentos()->where(
                    'estado',
                    '!=',
                    IntentoPafe::ESTADO_INCOMPLETO
                )->exists()
            ) {
                throw ValidationException::withMessages([
                    'participacion_id' => 'La participación ya tiene un intento completo. Revisa ese intento antes de registrar otro.',
                ]);
            }

            $cadete = $participacion->cadete;
            $nacimiento = $cadete->persona->fecha_nacimiento;
            $fecha = Carbon::parse($datos['fecha_efectiva'])->startOfDay();

            if ($nacimiento === null || $fecha->lt($nacimiento)) {
                throw ValidationException::withMessages([
                    'fecha_efectiva' => 'Verifica la fecha de nacimiento en la ficha del cadete.',
                ]);
            }

            $edad = (int) $nacimiento->diffInYears($fecha);

            if (!in_array($cadete->genero, ['masculino', 'femenino'], true)) {
                throw ValidationException::withMessages([
                    'participacion_id' => 'Completa el género en la ficha del cadete.',
                ]);
            }

            $version = VersionBaremoPafe::query()
                ->where('vigente_desde', '<=', $fecha->toDateString())
                ->orderByDesc('vigente_desde')
                ->first();

            $pruebas = PruebaFisicaPafe::query()
                ->whereIn('codigo', ['dominadas', 'abdominales', 'carrera_2_millas'])
                ->pluck('id', 'codigo');

            if (
                $version === null || $pruebas->count() !== 3
                || $version->escalas()
                    ->where('categoria', $cadete->genero)
                    ->where('edad', $edad)
                    ->whereIn('prueba_fisica_pafe_id', $pruebas->values()->all())
                    ->distinct()
                    ->count('prueba_fisica_pafe_id') !== 3
            ) {
                throw ValidationException::withMessages([
                    'fecha_efectiva' => 'Falta una escala vigente para la edad y el género del cadete.',
                ]);
            }

            $peso = (float) $cadete->peso_libras;
            $estatura = (float) $cadete->estatura_metros;
            $imc = $peso > 0 && $estatura > 0
                ? round($peso * 0.45359237 / ($estatura ** 2), 2)
                : null;

            if ($imc !== null && $imc > 9999.99) {
                throw ValidationException::withMessages([
                    'participacion_id' => 'Revisa el peso y la estatura en la ficha del cadete.',
                ]);
            }

            $intento = $participacion->intentos()->make([
                'oficial_examinador_id' => $datos['oficial_examinador_id'],
                'version_baremo_pafe_id' => $version->id,
                'fecha_efectiva' => $fecha,
                'edad_cumplida' => $edad,
                'categoria_aplicada' => $cadete->genero,
                'observaciones' => $datos['observaciones'] ?? null,
                'peso_libras' => $cadete->peso_libras,
                'estatura_metros' => $cadete->estatura_metros,
                'perfil_biofisico' => $cadete->perfil_biofisico,
                'imc' => $imc,
            ]);

            $intento->registrado_por_id = $registradoPor->id;
            $intento->estado = count($marcas) === 3
                ? IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION
                : IntentoPafe::ESTADO_INCOMPLETO;
            $intento->save();

            foreach ($marcas as $codigo => $marca) {
                $intento->resultados()->create([
                    'prueba_fisica_pafe_id' => $pruebas[$codigo],
                    'marca' => $marca,
                ]);
            }

            if ($intento->estado === IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION) {
                return app(CalcularResultadoPafe::class)->calcularYGuardar($intento);
            }

            return $intento;
        });
    }
}
