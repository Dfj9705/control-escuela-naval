<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JornadaPafeResource\Pages;
use App\Models\JornadaPafe;
use App\Models\PeriodoAcademico;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Models\Cadete;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\AsignacionSemestre;
use App\Models\Semestre;
use Filament\Notifications\Notification;
use App\Models\ParticipacionPafe;

class JornadaPafeResource extends Resource
{
    protected static ?string $model = JornadaPafe::class;

    protected static ?string $navigationGroup = 'Aptitud física';
    protected static ?string $navigationLabel = 'Jornadas PAFE';
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $modelLabel = 'jornada PAFE';
    protected static ?string $pluralModelLabel = 'jornadas PAFE';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('jornadas_pafe.ver') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny()
            && (auth()->user()?->can('jornadas_pafe.crear') ?? false);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('periodo_academico_id')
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
                ->required()
                ->exists('periodos_academicos', 'id'),

            Forms\Components\DatePicker::make('fecha_programada')
                ->label('Fecha programada')
                ->native(false)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fecha_programada')
                    ->label('Fecha programada')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('periodoAcademico.anio')
                    ->label('Año académico'),
                Tables\Columns\TextColumn::make('periodoAcademico.numero')
                    ->label('Período'),
            ])
            ->actions([
                Tables\Actions\Action::make('agregarParticipantes')
                    ->label('Agregar participantes')
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn(): bool => static::canCreate())
                    ->form([
                        Forms\Components\Select::make('cadete_ids')
                            ->label('Cadetes')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(fn(JornadaPafe $record): array => Cadete::query()
                                ->with('persona')
                                ->whereHas(
                                    'asignacionesSemestre',
                                    fn(Builder $query): Builder => $query->where(
                                        'periodo_academico_id',
                                        $record->periodo_academico_id
                                    )
                                )
                                ->whereDoesntHave(
                                    'participacionesPafe',
                                    fn(Builder $query): Builder => $query->where(
                                        'jornada_pafe_id',
                                        $record->id
                                    )
                                )
                                ->get()
                                ->sortBy(fn(Cadete $cadete): string => $cadete->persona->nombre_completo)
                                ->mapWithKeys(fn(Cadete $cadete): array => [
                                    $cadete->id => $cadete->persona->nombre_completo,
                                ])
                                ->all()),
                    ])
                    ->action(function (JornadaPafe $record, array $data): void {
                        abort_unless(static::canCreate(), 403);

                        $cadeteIds = collect($data['cadete_ids'])
                            ->unique()
                            ->values();

                        DB::transaction(function () use ($record, $cadeteIds): void {
                            $jornada = JornadaPafe::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            $cadetesValidos = Cadete::query()
                                ->whereKey($cadeteIds->all())
                                ->whereHas(
                                    'asignacionesSemestre',
                                    fn(Builder $query): Builder => $query->where(
                                        'periodo_academico_id',
                                        $jornada->periodo_academico_id
                                    )
                                )
                                ->pluck('id');

                            if ($cadetesValidos->count() !== $cadeteIds->count()) {
                                throw ValidationException::withMessages([
                                    'cadete_ids' => 'Todos los cadetes deben estar asignados al período de la jornada.',
                                ]);
                            }

                            foreach ($cadetesValidos as $cadeteId) {
                                $jornada->participaciones()->firstOrCreate([
                                    'cadete_id' => $cadeteId,
                                ]);
                            }
                        });
                    })
                    ->successNotificationTitle('Participantes agregados'),

                Tables\Actions\Action::make('agregarPorSemestre')
                    ->label('Agregar por semestre')
                    ->icon('heroicon-o-user-group')
                    ->visible(fn(): bool => static::canCreate())
                    ->form([
                        Forms\Components\Select::make('semestre_id')
                            ->label('Semestre')
                            ->options(fn(JornadaPafe $record): array => Semestre::query()
                                ->whereIn(
                                    'id',
                                    AsignacionSemestre::query()
                                        ->where('periodo_academico_id', $record->periodo_academico_id)
                                        ->select('semestre_id')
                                )
                                ->orderBy('numero')
                                ->pluck('nombre', 'id')
                                ->all())
                            ->required()
                            ->searchable(),
                    ])
                    ->action(function (JornadaPafe $record, array $data): void {
                        abort_unless(static::canCreate(), 403);

                        $agregados = DB::transaction(function () use ($record, $data): int {
                            $jornada = JornadaPafe::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            $cadeteIds = AsignacionSemestre::query()
                                ->where('periodo_academico_id', $jornada->periodo_academico_id)
                                ->where('semestre_id', $data['semestre_id'])
                                ->distinct()
                                ->pluck('cadete_id');

                            if ($cadeteIds->isEmpty()) {
                                throw ValidationException::withMessages([
                                    'semestre_id' => 'El semestre seleccionado no tiene cadetes asignados al período de esta jornada.',
                                ]);
                            }

                            $agregados = 0;

                            foreach ($cadeteIds as $cadeteId) {
                                $participacion = $jornada->participaciones()->firstOrCreate([
                                    'cadete_id' => $cadeteId,
                                ]);

                                if ($participacion->wasRecentlyCreated) {
                                    $agregados++;
                                }
                            }

                            return $agregados;
                        });

                        Notification::make()
                            ->success()
                            ->title("Participantes nuevos: {$agregados}")
                            ->send();
                    }),

                Tables\Actions\Action::make('verParticipantes')
                    ->label('Ver participantes')
                    ->icon('heroicon-o-users')
                    ->visible(fn(): bool => static::canViewAny())
                    ->modalHeading('Participantes de la jornada')
                    ->modalContent(function (JornadaPafe $record): \Illuminate\Contracts\View\View {
                        abort_unless(static::canViewAny(), 403);

                        $participaciones = $record->participaciones()
                            ->with('cadete.persona')
                            ->get()
                            ->sortBy(fn($participacion) => $participacion->cadete->persona->nombre_completo);

                        return view('filament.pafe.participantes-jornada', [
                            'participaciones' => $participaciones,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),

                Tables\Actions\Action::make('registrarMotivoPendiente')
                    ->label('Registrar motivo pendiente')
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn(): bool => static::canCreate())
                    ->form([
                        Forms\Components\Select::make('participacion_id')
                            ->label('Cadete')
                            ->options(fn(JornadaPafe $record): array => $record->participaciones()
                                ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE)
                                ->with('cadete.persona')
                                ->get()
                                ->sortBy(fn(ParticipacionPafe $participacion): string =>
                                    $participacion->cadete->persona->nombre_completo)
                                ->mapWithKeys(fn(ParticipacionPafe $participacion): array => [
                                    $participacion->id => $participacion->cadete->persona->nombre_completo,
                                ])
                                ->all())
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('motivo')
                            ->label('Motivo')
                            ->options([
                                ParticipacionPafe::MOTIVO_AUSENCIA => 'Ausencia',
                                ParticipacionPafe::MOTIVO_REBAJO_MEDICO => 'Rebajo médico',
                                'sin_motivo' => 'Quitar motivo',
                            ])
                            ->required()
                            ->rule('in:ausencia,rebajo_medico,sin_motivo'),
                    ])
                    ->action(function (JornadaPafe $record, array $data): void {
                        abort_unless(static::canCreate(), 403);

                        DB::transaction(function () use ($record, $data): void {
                            $participacion = $record->participaciones()
                                ->whereKey($data['participacion_id'])
                                ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE)
                                ->lockForUpdate()
                                ->first();

                            if ($participacion === null) {
                                throw ValidationException::withMessages([
                                    'participacion_id' => 'El cadete debe tener una participación pendiente en esta jornada.',
                                ]);
                            }

                            $participacion->update([
                                'motivo_pendiente' => $data['motivo'] === 'sin_motivo'
                                    ? null
                                    : $data['motivo'],
                            ]);
                        });
                    })
                    ->successNotificationTitle('Motivo actualizado'),
            ])
            ->defaultSort('fecha_programada', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJornadasPafe::route('/'),
            'create' => Pages\CreateJornadaPafe::route('/create'),
        ];
    }
}
