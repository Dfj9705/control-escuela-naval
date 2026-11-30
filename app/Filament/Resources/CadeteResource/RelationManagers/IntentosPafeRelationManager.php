<?php

namespace App\Filament\Resources\CadeteResource\RelationManagers;

use App\Filament\Resources\CadeteResource;
use App\Models\IntentoPafe;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use App\Models\PeriodoAcademico;

class IntentosPafeRelationManager extends RelationManager
{
    protected static string $relationship = 'intentosPafe';

    protected static ?string $title = 'Aptitud física';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return CadeteResource::canEdit($ownerRecord)
            && (auth()->user()?->can('jornadas_pafe.ver') ?? false);
    }

    public function mount(): void
    {
        abort_unless(static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass()), 403);

        parent::mount();
    }

    public function hydrate(): void
    {
        abort_unless(static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass()), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query): Builder => $query
                ->with('participacion.jornadaPafe.periodoAcademico'))
            ->defaultSort('fecha_efectiva', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('participacion.jornadaPafe.periodoAcademico.anio')
                    ->label('Año'),

                Tables\Columns\TextColumn::make('participacion.jornadaPafe.periodoAcademico.numero')
                    ->label('Período'),

                Tables\Columns\TextColumn::make('fecha_efectiva')
                    ->label('Fecha efectiva')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        IntentoPafe::ESTADO_INCOMPLETO => 'Incompleto',
                        IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION => 'Pendiente de confirmación',
                        IntentoPafe::ESTADO_CONFIRMADO => 'Confirmado',
                        IntentoPafe::ESTADO_CONFIRMACION_SIN_EFECTO => 'Confirmación sin efecto',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('nota_final')
                    ->label('Nota final')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periodo_academico')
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
                            'participacion.jornadaPafe',
                            fn(Builder $jornada): Builder => $jornada
                                ->where('periodo_academico_id', $periodoId),
                        );
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('verEvolucion')
                    ->label('Ver evolución')
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading('Evolución PAFE')
                    ->modalContent(function (): View {
                        abort_unless(
                            static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass()),
                            403,
                        );

                        $periodoId = $this->getTableFilterState('periodo_academico')['value'] ?? null;

                        $intentos = $this->getOwnerRecord()->intentosPafe()
                            ->where('intentos_pafe.estado', IntentoPafe::ESTADO_CONFIRMADO)
                            ->whereNotNull('intentos_pafe.nota_final')
                            ->when(filled($periodoId), fn(Builder $query): Builder => $query
                                ->whereHas(
                                    'participacion.jornadaPafe',
                                    fn(Builder $jornada): Builder => $jornada
                                        ->where('periodo_academico_id', $periodoId),
                                ))
                            ->orderByDesc('intentos_pafe.fecha_efectiva')
                            ->orderByDesc('intentos_pafe.id')
                            ->limit(2)
                            ->get();

                        return view('filament.pafe.evolucion-cadete', [
                            'ultima' => $intentos->get(0),
                            'anterior' => $intentos->get(1),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ])
            ->actions([
                Tables\Actions\Action::make('verMarcas')
                    ->label('Ver marcas')
                    ->modalHeading('Resultados por prueba')
                    ->modalContent(fn(IntentoPafe $record): View => view(
                        'filament.pafe.detalle-intento-cadete',
                        ['intento' => $record->load('resultados.pruebaFisica')],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ]);
    }
}
