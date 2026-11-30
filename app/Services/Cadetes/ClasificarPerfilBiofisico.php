<?php

namespace App\Services\Cadetes;

use DateTimeImmutable;

class ClasificarPerfilBiofisico
{
    public function clasificar(
        ?string $fechaNacimiento,
        mixed $pesoLibras,
        mixed $estaturaMetros
    ): ?string {
        if (
            blank($fechaNacimiento)
            || !is_numeric($pesoLibras)
            || !is_numeric($estaturaMetros)
            || (float) $pesoLibras <= 0
            || (float) $estaturaMetros <= 0
        ) {
            return null;
        }

        $fechaNacimiento = trim($fechaNacimiento);
        $formato = strlen($fechaNacimiento) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
        $hoy = now()->startOfDay()->toDateTimeImmutable();

        $nacimiento = DateTimeImmutable::createFromFormat(
            '!' . $formato,
            $fechaNacimiento,
            $hoy->getTimezone(),
        );

        if ($nacimiento === false || $nacimiento->format($formato) !== $fechaNacimiento) {
            return null;
        }

        $nacimiento = $nacimiento->setTime(0, 0);

        if ($nacimiento > $hoy) {
            return null;
        }

        $edad = $nacimiento->diff($hoy)->y;
        $imc = round(
            ((float) $pesoLibras * 0.45359237) / ((float) $estaturaMetros ** 2),
            2
        );

        return match (true) {
            $edad < 19 => null,
            $edad <= 24 => match (true) {
                    $imc < 19 => 'Déficit',
                    $imc <= 24 => 'Normal',
                    $imc >= 24.1 && $imc <= 30 => 'Sobrepeso',
                    $imc >= 30.1 && $imc <= 36 => 'Obesidad grado I',
                    $imc >= 37 => 'Obesidad grado II',
                    default => null,
                },
            $edad <= 34 => match (true) {
                    $imc < 20 => 'Déficit',
                    $imc <= 25 => 'Normal',
                    $imc >= 25.1 && $imc <= 31 => 'Sobrepeso',
                    $imc >= 31.1 && $imc <= 37 => 'Obesidad grado I',
                    $imc > 38 => 'Obesidad grado II',
                    default => null,
                },
            $edad <= 44 => match (true) {
                    $imc < 21 => 'Déficit',
                    $imc >= 21.1 && $imc <= 26 => 'Normal',
                    $imc >= 26.1 && $imc <= 32 => 'Sobrepeso',
                    $imc >= 32.1 && $imc <= 38 => 'Obesidad grado I',
                    $imc > 38.1 => 'Obesidad grado II',
                    default => null,
                },
            default => match (true) {
                    $imc < 22 => 'Déficit',
                    $imc >= 22.1 && $imc <= 27 => 'Normal',
                    $imc >= 27.1 && $imc <= 33 => 'Sobrepeso',
                    $imc >= 33.1 && $imc <= 39 => 'Obesidad grado I',
                    $imc > 39 => 'Obesidad grado II',
                    default => null,
                },
        };
    }
}
