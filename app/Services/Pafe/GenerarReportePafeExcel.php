<?php

namespace App\Services\Pafe;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class GenerarReportePafeExcel
{
    public function generar(array $filas): Spreadsheet
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Consolidado PAFE');

        $columnas = [
            'A' => ['periodo', 'Período', 12],
            'B' => ['jornada', 'Jornada', 22],
            'C' => ['catalogo', 'Catálogo', 14],
            'D' => ['cadete', 'Cadete', 38],
            'E' => ['semestre', 'Semestre', 15],
            'F' => ['seguimiento', 'Seguimiento', 30],
            'G' => ['fecha_efectiva', 'Fecha efectiva', 16],
            'H' => ['dominadas', 'Dominadas', 23],
            'I' => ['abdominales', 'Abdominales', 23],
            'J' => ['carrera', 'Carrera de dos millas', 25],
            'K' => ['nota_final', 'Nota final', 13],
        ];

        foreach ($columnas as $letra => [, $encabezado, $ancho]) {
            $hoja->setCellValue("{$letra}1", $encabezado);
            $hoja->getColumnDimension($letra)->setWidth($ancho);
        }

        $numeroFila = 2;

        foreach ($filas as $fila) {
            foreach ($columnas as $letra => [$campo]) {
                $valor = $fila[$campo];

                if ($valor === null) {
                    continue;
                }

                $celda = "{$letra}{$numeroFila}";

                if ($campo === 'nota_final') {
                    $hoja->setCellValueExplicit($celda, (float) $valor, DataType::TYPE_NUMERIC);
                    continue;
                }

                $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
            }

            $numeroFila++;
        }

        $hoja->getStyle('A1:K1')->getFont()->setBold(true);
        $hoja->freezePane('A2');
        $hoja->setAutoFilter('A1:K' . ($numeroFila - 1));

        if ($numeroFila > 2) {
            $hoja->getStyle('K2:K' . ($numeroFila - 1))
                ->getNumberFormat()
                ->setFormatCode('0.0000');
        }

        return $libro;
    }
}
