<?php

namespace App\Services\Pafe;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class GenerarReportePafePdf
{
    public function generar(array $filas): string
    {
        $escudo = public_path('images/eng_logo.png');

        $html = view('pdf.pafe.consolidado', [
            'filas' => $filas,
            'escudo' => is_file($escudo) ? $escudo : null,
            'fechaGeneracion' => now(),
        ])->render();

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'Letter',
            'orientation' => 'L',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 18,
            'margin_footer' => 8,
            'tempDir' => storage_path('app/mpdf'),
        ]);

        $pdf->SetTitle('Consolidado PAFE');
        $pdf->SetHTMLFooter(
            '<div style="text-align:center;font-size:8pt">'
            . 'Escuela Naval de Guatemala · Página {PAGENO} de {nbpg}'
            . '</div>'
        );
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
