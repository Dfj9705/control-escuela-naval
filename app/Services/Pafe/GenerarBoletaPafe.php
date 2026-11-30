<?php

namespace App\Services\Pafe;

use App\Models\IntentoPafe;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class GenerarBoletaPafe
{
    public function generar(IntentoPafe $intento): string
    {
        abort_unless(
            $intento->estado === IntentoPafe::ESTADO_CONFIRMADO,
            404
        );

        $intento->load([
            'participacion.cadete.persona',
            'participacion.cadete.grado',
            'examinador.persona',
            'examinador.grado',
            'resultados.pruebaFisica',
        ]);

        $codigos = $intento->resultados
            ->pluck('pruebaFisica.codigo')
            ->sort()
            ->values()
            ->all();

        abort_if(
            $intento->nota_final === null
            || $codigos !== ['abdominales', 'carrera_2_millas', 'dominadas']
            || $intento->resultados->contains(
                fn($resultado): bool => $resultado->puntaje === null
            ),
            409,
            'El intento confirmado no tiene los tres puntajes y la nota final.'
        );

        $escudo = public_path('images/eng_logo.png');

        $html = view('pdf.pafe.boleta', [
            'intento' => $intento,
            'escudo' => is_file($escudo) ? $escudo : null,
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'Letter',
            'orientation' => 'P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'tempDir' => storage_path('app/mpdf'),
        ]);

        $mpdf->SetTitle("Boleta PAFE No. {$intento->id}");
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
