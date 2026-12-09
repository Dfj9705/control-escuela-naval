<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SancionDisciplinariaResource;
use App\Models\SancionDisciplinaria;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NominaCumplimientoSanciones extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $title = 'Nómina de cumplimiento';

    protected static string $view = 'filament.pages.nomina-cumplimiento-sanciones';

    public static function getNavigationGroup(): ?string
    {
        return SancionDisciplinariaResource::getNavigationGroup();
    }

    public static function canAccess(): bool
    {
        return SancionDisciplinariaResource::canViewAny()
            && (auth()->user()?->can(
                'sanciones_disciplinarias.registrar_cumplimiento',
            ) ?? false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportarPdf')
                ->label('Descargar PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->action(fn(): StreamedResponse => $this->exportarPdf()),
        ];
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $filas = SancionDisciplinaria::query()
            ->where('estado', SancionDisciplinaria::ESTADO_CONFIRMADA)
            ->whereIn('tipo_sancion', [
                SancionDisciplinaria::TIPO_DEMERITOS,
                SancionDisciplinaria::TIPO_HORAS,
            ])
            ->with(['cadete.persona', 'faltaDisciplinaria'])
            ->withSum('cumplimientos as horas_acreditadas', 'horas_cumplidas')
            ->orderByRaw(
                'CASE WHEN tipo_sancion = ? THEN 0 ELSE 1 END',
                [SancionDisciplinaria::TIPO_DEMERITOS],
            )
            ->orderBy('fecha_falta')
            ->orderBy('id')
            ->get()
            ->map(function (SancionDisciplinaria $sancion): array {
                $cumplidas = (int) $sancion->horas_acreditadas;

                return [
                    'id' => $sancion->id,
                    'cadete' => $sancion->cadete->persona->nombre_completo,
                    'falta' => $sancion->faltaDisciplinaria->descripcion,
                    'tipo' => $sancion->tipo_sancion === SancionDisciplinaria::TIPO_DEMERITOS
                        ? 'Deméritos'
                        : 'Horas de arresto',
                    'total' => $sancion->cantidad_aplicada,
                    'cumplidas' => $cumplidas,
                    'saldo' => $sancion->cantidad_aplicada - $cumplidas,
                ];
            })
            ->filter(fn(array $fila): bool => $fila['saldo'] > 0)
            ->values();

        return [
            'filas' => $filas,
            'fechaGeneracion' => now()->timezone('America/Guatemala'),
        ];
    }

    private function exportarPdf(): StreamedResponse
    {
        $datos = $this->getViewData();

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'Letter',
            'orientation' => 'L',
            'tempDir' => storage_path('app/mpdf'),
        ]);

        $pdf->SetTitle('Nómina de cumplimiento de sanciones');
        $pdf->SetHTMLFooter(
            '<div style="text-align:center;font-size:8pt">'
            . 'Escuela Naval de Guatemala · Página {PAGENO} de {nbpg}'
            . '</div>',
        );

        $pdf->WriteHTML(
            '<style>
                body { font-size: 9pt; }
                h1 { font-size: 14pt; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #aaa; padding: 5px; }
                th { background-color: #eee; }
            </style>'
            . '<h1>Nómina de cumplimiento de sanciones</h1>'
            . view('filament.disciplina.tabla-nomina-cumplimiento', $datos)->render(),
        );

        $contenido = $pdf->Output('', Destination::STRING_RETURN);
        $fecha = $datos['fechaGeneracion']->format('Y-m-d');

        return response()->streamDownload(
            static function () use ($contenido): void {
                echo $contenido;
            },
            "nomina-cumplimiento-{$fecha}.pdf",
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }
}
