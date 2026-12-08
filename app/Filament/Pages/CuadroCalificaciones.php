<?php

namespace App\Filament\Pages;

use App\Models\PeriodoAcademico;
use App\Models\Semestre;
use App\Services\Academico\ReporteCalificacionesSemestre;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CuadroCalificaciones extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Organización académica';

    protected static ?string $title = 'Cuadro de calificaciones';

    protected static string $view = 'filament.pages.cuadro-calificaciones';

    public ?array $data = [];

    #[Locked]
    public ?array $filtrosAplicados = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reportes_academicos.ver') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('periodo_id')
                ->label('Período académico')
                ->options(fn(): array => PeriodoAcademico::query()
                    ->orderByDesc('anio')
                    ->orderByDesc('numero')
                    ->get()
                    ->mapWithKeys(fn(PeriodoAcademico $periodo): array => [
                        $periodo->id => "{$periodo->anio}-{$periodo->numero}",
                    ])
                    ->all())
                ->exists('periodos_academicos', 'id')
                ->required()
                ->live()
                ->afterStateUpdated(fn(Set $set) => $set('evaluaciones', [])),

            Select::make('semestre_id')
                ->label('Semestre')
                ->options(fn(): array => Semestre::query()
                    ->orderBy('numero')
                    ->pluck('nombre', 'id')
                    ->all())
                ->exists('semestres', 'id')
                ->required()
                ->live()
                ->afterStateUpdated(fn(Set $set) => $set('evaluaciones', [])),

            Select::make('evaluaciones')
                ->label('Evaluaciones')
                ->multiple()
                ->required()
                ->rule('array')
                ->disabled(fn(Get $get): bool =>
                    !$get('periodo_id') || !$get('semestre_id'))
                ->options(fn(Get $get): array => $this->opcionesEvaluaciones($get))
                ->in(fn(Get $get): array =>
                    array_keys($this->opcionesEvaluaciones($get)))
                ->validationMessages([
                    'in' => 'Seleccioná evaluaciones disponibles para este período y semestre.',
                ]),
        ])->columns(3)->statePath('data');
    }

    private function opcionesEvaluaciones(Get $get): array
    {
        $periodoId = (int) $get('periodo_id');
        $semestreId = (int) $get('semestre_id');

        if (!$periodoId || !$semestreId) {
            return [];
        }

        return app(ReporteCalificacionesSemestre::class)
            ->opciones($periodoId, $semestreId);
    }

    public function consultar(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->filtrosAplicados = $this->form->getState();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $filtros = $this->filtrosAplicados;

        return [
            'reporte' => $filtros === null ? null
                : app(ReporteCalificacionesSemestre::class)->generar(
                    (int) $filtros['periodo_id'],
                    (int) $filtros['semestre_id'],
                    $filtros['evaluaciones'],
                ),
        ];
    }

    public function descargarExcel(): StreamedResponse
    {
        $datos = $this->datosExportacion();

        return response()->streamDownload(function () use ($datos): void {
            $libro = new Spreadsheet();

            try {
                foreach ($datos['reporte']['cuadros'] as $indice => $cuadro) {
                    $hoja = $indice === 0 ? $libro->getActiveSheet() : $libro->createSheet();
                    $hoja->setTitle($cuadro['titulo']);
                    $hoja->setCellValueExplicit('A1', $datos['titulo'], DataType::TYPE_STRING);
                    $hoja->setCellValue('A2', 'Cadete');
                    $hoja->getColumnDimension('A')->setWidth(36);

                    foreach ($datos['reporte']['columnas'] as $i => $columna) {
                        $letra = Coordinate::stringFromColumnIndex($i + 2);
                        $hoja->setCellValueExplicit(
                            "{$letra}2",
                            $columna['codigo'],
                            DataType::TYPE_STRING,
                        );
                        $hoja->getColumnDimension($letra)->setWidth(15);
                    }

                    foreach ($cuadro['filas'] as $i => $fila) {
                        $numeroFila = $i + 3;
                        $hoja->setCellValueExplicit(
                            "A{$numeroFila}",
                            $fila['cadete'],
                            DataType::TYPE_STRING,
                        );

                        foreach ($datos['reporte']['columnas'] as $j => $columna) {
                            $letra = Coordinate::stringFromColumnIndex($j + 2);
                            $celda = "{$letra}{$numeroFila}";
                            $valor = $fila['celdas'][$columna['id']];

                            if (is_numeric($valor)) {
                                $hoja->setCellValueExplicit(
                                    $celda,
                                    (float) $valor,
                                    DataType::TYPE_NUMERIC,
                                );
                                $hoja->getStyle($celda)->getNumberFormat()->setFormatCode('0.00');
                            } else {
                                $hoja->setCellValueExplicit($celda, $valor, DataType::TYPE_STRING);
                            }
                        }
                    }

                    $ultimaColumna = Coordinate::stringFromColumnIndex(
                        count($datos['reporte']['columnas']) + 1,
                    );

                    $hoja->getStyle("A1:{$ultimaColumna}2")->getFont()->setBold(true);
                    $hoja->freezePane('B3');
                }

                $libro->setActiveSheetIndex(0);
                (new Xlsx($libro))->save('php://output');
            } finally {
                $libro->disconnectWorksheets();
            }
        }, 'cuadro-calificaciones.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function descargarPdf(): StreamedResponse
    {
        $datos = $this->datosExportacion();

        $pdf = new Mpdf(['format' => 'A4-L']);
        $pdf->WriteHTML(view('filament.pages.partials.cuadro-calificaciones-pdf', $datos)->render());

        $contenido = $pdf->Output('', Destination::STRING_RETURN);

        return response()->streamDownload(
            fn() => print ($contenido),
            'cuadro-calificaciones.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function datosExportacion(): array
    {
        abort_unless(static::canAccess(), 403);
        abort_if($this->filtrosAplicados === null, 422, 'Primero consultá el reporte.');

        $filtros = $this->filtrosAplicados;
        $periodo = PeriodoAcademico::findOrFail($filtros['periodo_id']);
        $semestre = Semestre::findOrFail($filtros['semestre_id']);

        $reporte = app(ReporteCalificacionesSemestre::class)->generar(
            $periodo->id,
            $semestre->id,
            $filtros['evaluaciones'],
        );

        abort_if($reporte['cuadros'] === [], 422, 'No hay evaluaciones para exportar.');

        return [
            'titulo' => "Cuadro de calificaciones · {$periodo->anio}-{$periodo->numero}"
                . " · {$semestre->nombre}",
            'reporte' => $reporte,
        ];
    }
}
