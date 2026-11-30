<?php

namespace App\Http\Controllers\Pafe;

use App\Http\Controllers\Controller;
use App\Models\IntentoPafe;
use App\Services\Pafe\GenerarBoletaPafe;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BoletaPafeController extends Controller
{
    public function __invoke(
        Request $request,
        IntentoPafe $intento,
        GenerarBoletaPafe $generador
    ): Response {
        $usuario = $request->user();

        abort_unless(
            $usuario->can('jornadas_pafe.ver')
            && $usuario->can('intentos_pafe.imprimir'),
            403
        );

        return response($generador->generar($intento), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"boleta-pafe-{$intento->id}.pdf\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
