<?php

namespace App\Filament\Pages;

use App\Models\AsignacionSemestre;
use App\Models\Peloton;
use App\Models\PeriodoAcademico;
use App\Models\Semestre;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Illuminate\Database\Eloquent\Builder;

class CadetesPorSemestre extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Organización académica';

    protected static ?string $navigationLabel = 'Cadetes por semestre';

    protected static ?string $title = 'Cadetes por semestre';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.cadetes-por-semestre';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('asignaciones.ver') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AsignacionSemestre::query()
                    ->with([
                        'cadete.persona',
                        'cadete.grado',
                        'cadete.promocion',
                        'semestre',
                        'periodoAcademico',
                    ])
            )
            ->columns([
                Tables\Columns\TextColumn::make('cadete.persona.catalogo')
                    ->label('Catálogo')
                    ->searchable(),

                Tables\Columns\TextColumn::make('cadete.persona.nombre_completo')
                    ->label('Nombre completo')
                    ->sortable()
                    ->searchable([
                        'segundo_apellido',
                        'primer_apellido',
                        'segundo_nombre',
                        'primer_nombre',
                    ])
                    ->getStateUsing(
                        fn(AsignacionSemestre $record): string =>
                            $record->cadete?->persona?->nombre_completo ?? ''
                    )->sortable([
                            'segundo_apellido',
                            'primer_apellido',
                            'segundo_nombre',
                            'primer_nombre',
                        ]),

                Tables\Columns\TextColumn::make('cadete.grado.abreviatura')->label('Grado'),
                Tables\Columns\TextColumn::make('cadete.promocion.numero')->label('Promoción')->sortable(),
                Tables\Columns\TextColumn::make('semestre.nombre')->label('Semestre')->badge()->sortable()->color('info'),
                Tables\Columns\TextColumn::make('periodoAcademico.anio')->label('Año'),
                Tables\Columns\TextColumn::make('periodoAcademico.numero')->label('Período')->formatStateUsing(
                    fn($state): string => (int) $state === 1 ? 'Primero' : 'Segundo'
                ),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periodo_academico_id')
                    ->label('Período académico')
                    ->options(
                        fn(): array =>
                            PeriodoAcademico::query()
                                ->orderByDesc('anio')
                                ->orderByDesc('numero')
                                ->get()
                                ->mapWithKeys(
                                    fn(PeriodoAcademico $periodo): array => [
                                        $periodo->id =>
                                            "{$periodo->anio} - "
                                            . ($periodo->numero === 1 ? 'I' : 'II'),
                                    ]
                                )
                                ->all()
                    )
                    ->default(
                        fn() => PeriodoAcademico::query()
                            ->where('activo', true)
                            ->value('id')
                    ),

                Tables\Filters\SelectFilter::make('semestre_id')
                    ->label('Semestre')
                    ->relationship('semestre', 'nombre')
                    ->preload(),

                Tables\Filters\SelectFilter::make('peloton_id')
                    ->label('Pelotón')
                    ->options(fn(): array => Peloton::query()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $pelotonId = $data['value'] ?? null;

                        if (blank($pelotonId)) {
                            return $query;
                        }

                        $hoy = today()->toDateString();

                        return $query->whereHas(
                            'cadete.asignacionesPeloton',
                            fn(Builder $asignaciones): Builder => $asignaciones
                                ->where('peloton_id', $pelotonId)
                                ->whereDate('fecha_inicio', '<=', $hoy)
                                ->where(fn(Builder $vigencia): Builder => $vigencia
                                    ->whereNull('fecha_fin')
                                    ->orWhereDate('fecha_fin', '>=', $hoy))
                        );
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50]);
    }

    public function getResumenSemestres(): array
    {
        $filtros = $this->tableFilters ?? [];

        $periodoId = data_get(
            $filtros,
            'periodo_academico_id.value'
        );

        if (blank($periodoId)) {
            return [
                'total' => 0,
                'semestres' => [],
            ];
        }

        $asignaciones = AsignacionSemestre::query()
            ->selectRaw('semestre_id, COUNT(*) as total')
            ->where('periodo_academico_id', $periodoId)
            ->groupBy('semestre_id')
            ->pluck('total', 'semestre_id');

        $semestres = Semestre::query()
            ->whereIn('id', $asignaciones->keys())
            ->orderBy('numero')
            ->get()
            ->map(fn(Semestre $semestre): array => [
                'nombre' => $semestre->nombre,
                'total' => (int) $asignaciones->get($semestre->id, 0),
            ])
            ->all();

        return [
            'total' => array_sum(array_column($semestres, 'total')),
            'semestres' => $semestres,
        ];
    }
}
