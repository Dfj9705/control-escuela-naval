<?php

namespace Database\Seeders;

use App\Models\PruebaFisicaPafe;
use Illuminate\Database\Seeder;

class PruebasFisicasPafeSeeder extends Seeder
{
    public function run(): void
    {
        $pruebas = [
            'dominadas' => [
                'nombre' => 'Dominadas',
                'unidad' => 'repeticiones',
            ],
            'abdominales' => [
                'nombre' => 'Abdominales',
                'unidad' => 'repeticiones',
            ],
            'carrera_2_millas' => [
                'nombre' => 'Carrera de dos millas',
                'unidad' => 'segundos',
            ],
        ];

        foreach ($pruebas as $codigo => $datos) {
            PruebaFisicaPafe::updateOrCreate(['codigo' => $codigo], $datos);
        }
    }
}
