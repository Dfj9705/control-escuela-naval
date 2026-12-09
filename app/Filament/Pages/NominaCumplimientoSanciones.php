<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SancionDisciplinariaResource;
use App\Models\SancionDisciplinaria;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use App\Services\Disciplina\RegistrarCumplimientoSancion;
use Filament\Forms\Components\Textarea;

class NominaCumplimientoSanciones extends Page
{
    public ?string $fechaJornada = null;

    #[Locked]
    public ?string $jornadaAplicada = null;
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

            Action::make('programarCumplimiento')
                ->label('Programar cumplimiento')
                ->icon('heroicon-o-calendar-days')
                ->authorize(fn(): bool => static::canAccess())
                ->form([
                    Select::make('sancion_id')
                        ->label('Sanción')
                        ->options(fn(): array => $this->datosNomina(null)['filas']
                            ->mapWithKeys(fn(array $fila): array => [
                                $fila['id'] => "#{$fila['id']} · {$fila['cadete']} · "
                                    . "{$fila['tipo']} · Saldo: {$fila['saldo']} h",
                            ])
                            ->all())
                        ->searchable()
                        ->required()
                        ->rules(['integer', 'min:1']),

                    DatePicker::make('fecha_programada')
                        ->label('Fecha de la jornada')
                        ->minDate(fn() => today('America/Guatemala'))
                        ->required(),

                    TextInput::make('horas_programadas')
                        ->label('Horas programadas')
                        ->integer()
                        ->minValue(1)
                        ->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    $error = $this->guardarProgramacion($data);

                    if ($error !== null) {
                        Notification::make()->title($error)->warning()->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->title('Programación guardada')
                        ->success()
                        ->send();
                }),

            Action::make('acreditarCumplimiento')
                ->label('Acreditar cumplimiento')
                ->icon('heroicon-o-check-circle')
                ->authorize(fn(): bool => static::canAccess())
                ->visible(fn(): bool => $this->jornadaAplicada !== null
                    && $this->jornadaAplicada <= today('America/Guatemala')->toDateString())
                ->form([
                    Select::make('sancion_id')
                        ->label('Sanción programada')
                        ->options(fn(): array => $this->jornadaAplicada === null
                            ? []
                            : $this->datosNomina($this->jornadaAplicada)['filas']
                                ->filter(fn(array $fila): bool =>
                                    $fila['saldo'] > 0
                                    && $fila['programadas'] > $fila['cumplidas_jornada'])
                                ->mapWithKeys(fn(array $fila): array => [
                                    $fila['id'] => "#{$fila['id']} · {$fila['cadete']} · {$fila['tipo']}",
                                ])
                                ->all())
                        ->searchable()
                        ->required()
                        ->rules(['integer', 'min:1']),

                    TextInput::make('horas_cumplidas')
                        ->label('Horas cumplidas')
                        ->integer()
                        ->minValue(1)
                        ->required(),

                    Textarea::make('observacion')
                        ->label('Observación')
                        ->maxLength(1000),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless(static::canAccess(), 403);
                    abort_if($this->jornadaAplicada === null, 422);

                    $error = app(RegistrarCumplimientoSancion::class)->registrar(
                        sancionId: (int) $data['sancion_id'],
                        fecha: $this->jornadaAplicada,
                        horas: (int) $data['horas_cumplidas'],
                        usuario: auth()->user(),
                        observacion: $data['observacion'] ?? null,
                        desdeJornada: true,
                    );

                    if ($error !== null) {
                        Notification::make()->title($error)->warning()->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->title('Cumplimiento acreditado')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return $this->datosNomina($this->jornadaAplicada);
    }

    private function datosNomina(?string $jornada): array
    {
        abort_unless(static::canAccess(), 403);

        $consulta = SancionDisciplinaria::query()
            ->where('estado', SancionDisciplinaria::ESTADO_CONFIRMADA)
            ->whereIn('tipo_sancion', [
                SancionDisciplinaria::TIPO_DEMERITOS,
                SancionDisciplinaria::TIPO_HORAS,
            ])
            ->with(['cadete.persona', 'faltaDisciplinaria'])
            ->withSum('cumplimientos as horas_acreditadas', 'horas_cumplidas');

        if ($jornada !== null) {
            $consulta
                ->withWhereHas('programacionesCumplimiento', fn($query) =>
                    $query->where('fecha_programada', $jornada))
                ->withSum([
                    'cumplimientos as horas_acreditadas_jornada' => fn($query) =>
                        $query->where('fecha_cumplimiento', $jornada),
                ], 'horas_cumplidas');
        }

        $filas = $consulta
            ->orderByRaw(
                'CASE WHEN tipo_sancion = ? THEN 0 ELSE 1 END',
                [SancionDisciplinaria::TIPO_DEMERITOS],
            )
            ->orderBy('fecha_falta')
            ->orderBy('id')
            ->get()
            ->map(function (SancionDisciplinaria $sancion) use ($jornada): array {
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
                    'saldo' => max(0, $sancion->cantidad_aplicada - $cumplidas),
                    'programadas' => $jornada === null
                        ? null
                        : $sancion->programacionesCumplimiento->first()?->horas_programadas,
                    'cumplidas_jornada' => (int) $sancion->horas_acreditadas_jornada,
                ];
            })
            ->filter(fn(array $fila): bool => $jornada !== null || $fila['saldo'] > 0)
            ->values();

        return [
            'filas' => $filas,
            'jornada' => $jornada,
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
        $fecha = $datos['jornada'] ?? $datos['fechaGeneracion']->format('Y-m-d');

        return response()->streamDownload(
            static function () use ($contenido): void {
                echo $contenido;
            },
            "nomina-cumplimiento-{$fecha}.pdf",
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }

    private function guardarProgramacion(array $data): ?string
    {
        abort_unless(static::canAccess(), 403);

        return DB::transaction(function () use ($data): ?string {
            $hoy = today('America/Guatemala')->toDateString();
            $fecha = $data['fecha_programada'];
            $horas = (int) $data['horas_programadas'];

            if ($fecha < $hoy) {
                return 'La fecha de programación debe ser hoy o posterior.';
            }

            $sancion = SancionDisciplinaria::query()
                ->lockForUpdate()
                ->find($data['sancion_id']);

            if (
                $sancion === null
                || !$sancion->estaConfirmada()
                || !in_array($sancion->tipo_sancion, [
                    SancionDisciplinaria::TIPO_HORAS,
                    SancionDisciplinaria::TIPO_DEMERITOS,
                ], true)
            ) {
                return 'Seleccioná una sanción confirmada de horas o deméritos.';
            }

            $acreditadasPorFecha = $sancion->cumplimientos()
                ->selectRaw('fecha_cumplimiento, SUM(horas_cumplidas) as total')
                ->groupBy('fecha_cumplimiento')
                ->pluck('total', 'fecha_cumplimiento');

            $reservadas = $sancion->programacionesCumplimiento()
                ->where('fecha_programada', '>=', $hoy)
                ->where('fecha_programada', '!=', $fecha)
                ->get()
                ->sum(function ($programacion) use ($acreditadasPorFecha): int {
                    $fechaProgramada = $programacion->fecha_programada->toDateString();

                    return max(
                        0,
                        $programacion->horas_programadas
                        - (int) $acreditadasPorFecha->get($fechaProgramada, 0),
                    );
                });

            $disponibles = max(
                0,
                $sancion->cantidad_aplicada
                - (int) $acreditadasPorFecha->sum()
                - $reservadas,
            );

            $acreditadasEnLaFecha = (int) $acreditadasPorFecha->get($fecha, 0);
            $maximoParaLaFecha = $disponibles + $acreditadasEnLaFecha;

            if ($horas < max(1, $acreditadasEnLaFecha) || $horas > $maximoParaLaFecha) {
                return "Para esa fecha hay {$disponibles} h adicionales disponibles "
                    . "y {$acreditadasEnLaFecha} h ya acreditadas.";
            }

            $sancion->programacionesCumplimiento()->updateOrCreate(
                ['fecha_programada' => $fecha],
                [
                    'horas_programadas' => $horas,
                    'programado_por' => auth()->id(),
                ],
            );

            return null;
        });
    }

    public function consultarJornada(): void
    {
        abort_unless(static::canAccess(), 403);

        $datos = $this->validate([
            'fechaJornada' => ['required', 'date_format:Y-m-d'],
        ]);

        $this->jornadaAplicada = $datos['fechaJornada'];
    }

    public function verSaldosPendientes(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->reset('fechaJornada', 'jornadaAplicada');
        $this->resetValidation('fechaJornada');
    }
}
