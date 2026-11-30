<?php

namespace App\Filament\Pages;

use App\Models\IntentoPafe;
use App\Models\ParticipacionPafe;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Models\PeriodoAcademico;
use App\Models\AsignacionSemestre;
use App\Models\JornadaPafe;
use App\Models\Semestre;
use Illuminate\Contracts\View\View;
use App\Services\Pafe\GenerarReportePafePdf;
use App\Services\Pafe\GenerarReportePafeExcel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
class ReportePafe extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $view = 'filament.pages.reporte-pafe';

    protected static ?string $title = 'Reporte PAFE';
    protected static ?string $navigationGroup = 'Reportes';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('jornadas_pafe.ver') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                abort_unless(static::canAccess(), 403);

                return ParticipacionPafe::query()
                    ->with([
                        'cadete.persona',
                        'jornadaPafe.periodoAcademico',
                    ])
                    ->addSelect([
                        'semestre_nombre' => AsignacionSemestre::query()
                            ->join('semestres', 'semestres.id', '=', 'asignaciones_semestre.semestre_id')
                            ->join(
                                'jornadas_pafe',
                                'jornadas_pafe.periodo_academico_id',
                                '=',
                                'asignaciones_semestre.periodo_academico_id',
                            )
                            ->whereColumn('jornadas_pafe.id', 'participaciones_pafe.jornada_pafe_id')
                            ->whereColumn('asignaciones_semestre.cadete_id', 'participaciones_pafe.cadete_id')
                            ->select('semestres.nombre')
                            ->limit(1),
                    ])
                    ->with('intentoConfirmado.resultados.pruebaFisica')
                    ->withExists([
                        'intentos as tiene_intento_pendiente' => fn(Builder $query): Builder =>
                            $query->where('estado', IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION),
                    ]);
            })
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('jornada_pafe_id')
                    ->label('N.º de jornada'),

                Tables\Columns\TextColumn::make('jornadaPafe.fecha_programada')
                    ->label('Fecha programada')
                    ->date('d/m/Y'),

                Tables\Columns\TextColumn::make('jornadaPafe.periodoAcademico.anio')
                    ->label('Año'),

                Tables\Columns\TextColumn::make('jornadaPafe.periodoAcademico.numero')
                    ->label('Período'),

                Tables\Columns\TextColumn::make('cadete.persona.catalogo')
                    ->label('Catálogo')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('cadete.persona.nombre_completo')
                    ->label('Cadete'),

                Tables\Columns\TextColumn::make('semestre_nombre')
                    ->label('Semestre')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('intentoConfirmado.fecha_efectiva')
                    ->label('Fecha efectiva')
                    ->date('d/m/Y')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('dominadas_confirmadas')
                    ->label('Dominadas')
                    ->getStateUsing(fn(ParticipacionPafe $record): ?string =>
                        self::formatearResultado($record, 'dominadas'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('abdominales_confirmados')
                    ->label('Abdominales')
                    ->getStateUsing(fn(ParticipacionPafe $record): ?string =>
                        self::formatearResultado($record, 'abdominales'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('carrera_confirmada')
                    ->label('Carrera de dos millas')
                    ->getStateUsing(fn(ParticipacionPafe $record): ?string =>
                        self::formatearResultado($record, 'carrera_2_millas'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('intentoConfirmado.nota_final')
                    ->label('Nota final')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Seguimiento')
                    ->badge()
                    ->formatStateUsing(
                        fn(string $state, ParticipacionPafe $record): string =>
                            match (true) {
                                $state === ParticipacionPafe::ESTADO_EVALUADA => 'Evaluado',
                                (bool) $record->tiene_intento_pendiente => 'Pendiente de confirmación',
                                default => 'Pendiente',
                            }
                    ),

                Tables\Columns\TextColumn::make('motivo_pendiente')
                    ->label('Motivo pendiente')
                    ->getStateUsing(
                        fn(ParticipacionPafe $record): ?string =>
                            $record->estado === ParticipacionPafe::ESTADO_PENDIENTE
                            && !$record->tiene_intento_pendiente
                            ? match ($record->motivo_pendiente) {
                                ParticipacionPafe::MOTIVO_AUSENCIA => 'Ausencia',
                                ParticipacionPafe::MOTIVO_REBAJO_MEDICO => 'Rebajo médico',
                                default => null,
                            }
                            : null
                    )
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periodo_academico_id')
                    ->label('Período académico')
                    ->options(fn(): array => PeriodoAcademico::query()
                        ->orderByDesc('anio')
                        ->orderByDesc('numero')
                        ->get(['id', 'anio', 'numero'])
                        ->mapWithKeys(fn(PeriodoAcademico $periodo): array => [
                            $periodo->id => "{$periodo->anio} — Período {$periodo->numero}",
                        ])
                        ->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $periodoId = $data['value'] ?? null;

                        if (blank($periodoId)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'jornadaPafe',
                            fn(Builder $jornada): Builder => $jornada
                                ->where('periodo_academico_id', $periodoId),
                        );
                    }),

                Tables\Filters\SelectFilter::make('semestre_id')
                    ->label('Semestre')
                    ->options(fn(): array => Semestre::query()
                        ->orderBy('numero')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $semestreId = $data['value'] ?? null;

                        if (blank($semestreId)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'jornadaPafe',
                            fn(Builder $jornada): Builder => $jornada->whereExists(
                                AsignacionSemestre::query()
                                    ->selectRaw('1')
                                    ->whereColumn('asignaciones_semestre.cadete_id', 'participaciones_pafe.cadete_id')
                                    ->whereColumn('asignaciones_semestre.periodo_academico_id', 'jornadas_pafe.periodo_academico_id')
                                    ->where('asignaciones_semestre.semestre_id', $semestreId)
                            ),
                        );
                    }),

                Tables\Filters\SelectFilter::make('jornada_pafe_id')
                    ->label('Jornada')
                    ->options(fn(): array => JornadaPafe::query()
                        ->orderByDesc('fecha_programada')
                        ->orderByDesc('id')
                        ->get(['id', 'fecha_programada'])
                        ->mapWithKeys(fn(JornadaPafe $jornada): array => [
                            $jornada->id => sprintf(
                                'Jornada #%d — %s',
                                $jornada->id,
                                $jornada->fecha_programada->format('d/m/Y'),
                            ),
                        ])
                        ->all())
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('verMarcas')
                    ->label('Ver marcas')
                    ->icon('heroicon-o-eye')
                    ->visible(fn(ParticipacionPafe $record): bool =>
                        $record->intentoConfirmado !== null)
                    ->modalHeading('Resultados por prueba')
                    ->modalContent(function (ParticipacionPafe $record): View {
                        abort_unless(static::canAccess(), 403);

                        $intento = $record->intentoConfirmado()
                            ->with('resultados.pruebaFisica')
                            ->firstOrFail();

                        return view('filament.pafe.detalle-intento-cadete', [
                            'intento' => $intento,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('verResumen')
                    ->label('Ver resumen')
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading('Resumen de evaluaciones PAFE')
                    ->modalContent(function (): View {
                        abort_unless(static::canAccess(), 403);

                        $consulta = $this->getFilteredTableQuery();

                        $inscritos = (clone $consulta)->count();

                        $evaluados = (clone $consulta)
                            ->where('participaciones_pafe.estado', ParticipacionPafe::ESTADO_EVALUADA)
                            ->count();

                        $porConfirmar = (clone $consulta)
                            ->where('participaciones_pafe.estado', ParticipacionPafe::ESTADO_PENDIENTE)
                            ->whereHas('intentos', fn(Builder $query): Builder => $query
                                ->where('estado', IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION))
                            ->count();

                        return view('filament.pafe.resumen-reporte', [
                            'inscritos' => $inscritos,
                            'evaluados' => $evaluados,
                            'porConfirmar' => $porConfirmar,
                            'pendientes' => $inscritos - $evaluados - $porConfirmar,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),

                Tables\Actions\Action::make('exportarPdf')
                    ->label('Exportar PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function () {
                        abort_unless(static::canAccess(), 403);

                        $pdf = app(GenerarReportePafePdf::class)
                            ->generar($this->filasParaExportar());

                        return response()->streamDownload(
                            static function () use ($pdf): void {
                                echo $pdf;
                            },
                            'consolidado-pafe.pdf',
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),

                Tables\Actions\Action::make('exportarExcel')
                    ->label('Exportar Excel')
                    ->icon('heroicon-o-table-cells')
                    ->action(function () {
                        abort_unless(static::canAccess(), 403);

                        $libro = app(GenerarReportePafeExcel::class)
                            ->generar($this->filasParaExportar());

                        return response()->streamDownload(
                            static function () use ($libro): void {
                                try {
                                    (new Xlsx($libro))->save('php://output');
                                } finally {
                                    $libro->disconnectWorksheets();
                                }
                            },
                            'consolidado-pafe.xlsx',
                            [
                                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'Cache-Control' => 'private, no-store',
                            ],
                        );
                    }),
            ])
            ->emptyStateHeading('Aún no hay participantes en jornadas PAFE');
    }

    private static function formatearResultado(
        ParticipacionPafe $participacion,
        string $codigo,
    ): ?string {
        $resultado = $participacion->intentoConfirmado?->resultados
            ->first(fn($resultado): bool => $resultado->pruebaFisica->codigo === $codigo);

        if ($resultado === null) {
            return null;
        }

        $marca = $codigo === 'carrera_2_millas'
            ? sprintf('%02d:%02d', intdiv($resultado->marca, 60), $resultado->marca % 60)
            : "{$resultado->marca} rep.";

        return "{$marca} · {$resultado->puntaje} pts";
    }

    private function filasParaExportar(): array
    {
        return $this->getFilteredTableQuery()
            ->orderBy('participaciones_pafe.jornada_pafe_id')
            ->orderBy('participaciones_pafe.id')
            ->get()
            ->map(function (ParticipacionPafe $participacion): array {
                $jornada = $participacion->jornadaPafe;
                $periodo = $jornada->periodoAcademico;
                $persona = $participacion->cadete->persona;
                $intento = $participacion->intentoConfirmado;

                $seguimiento = match (true) {
                    $participacion->estado === ParticipacionPafe::ESTADO_EVALUADA => 'Evaluado',
                    (bool) $participacion->tiene_intento_pendiente => 'Pendiente de confirmación',
                    default => 'Pendiente',
                };

                if ($seguimiento === 'Pendiente') {
                    $seguimiento = match ($participacion->motivo_pendiente) {
                        ParticipacionPafe::MOTIVO_AUSENCIA => 'Pendiente por ausencia',
                        ParticipacionPafe::MOTIVO_REBAJO_MEDICO => 'Pendiente por rebajo médico',
                        default => $seguimiento,
                    };
                }

                return [
                    'periodo' => "{$periodo->anio} / {$periodo->numero}",
                    'jornada' => "#{$jornada->id} · {$jornada->fecha_programada->format('d/m/Y')}",
                    'catalogo' => $persona->catalogo,
                    'cadete' => $persona->nombre_completo,
                    'semestre' => $participacion->semestre_nombre,
                    'seguimiento' => $seguimiento,
                    'fecha_efectiva' => $intento?->fecha_efectiva?->format('d/m/Y'),
                    'dominadas' => self::formatearResultado($participacion, 'dominadas'),
                    'abdominales' => self::formatearResultado($participacion, 'abdominales'),
                    'carrera' => self::formatearResultado($participacion, 'carrera_2_millas'),
                    'nota_final' => $intento?->nota_final,
                ];
            })
            ->all();
    }
}
