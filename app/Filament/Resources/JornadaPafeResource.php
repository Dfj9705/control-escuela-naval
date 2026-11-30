<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JornadaPafeResource\Pages;
use App\Models\JornadaPafe;
use App\Models\PeriodoAcademico;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Table;
use App\Models\Cadete;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\AsignacionSemestre;
use App\Models\Semestre;
use Filament\Notifications\Notification;
use App\Models\ParticipacionPafe;
use App\Models\IntentoPafe;
use App\Models\Oficial;
use App\Services\Pafe\RegistrarIntentoPafe;
use App\Services\Pafe\CalcularResultadoPafe;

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

                ActionGroup::make([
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

                    Tables\Actions\Action::make('registrarIntento')
                        ->label('Registrar intento')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->visible(fn(): bool => static::canViewAny()
                            && (auth()->user()?->can('intentos_pafe.registrar') ?? false))
                        ->form([
                            Forms\Components\Select::make('participacion_id')
                                ->label('Cadete')
                                ->options(fn(JornadaPafe $record): array => $record->participaciones()
                                    ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE)
                                    ->whereDoesntHave(
                                        'intentos',
                                        fn(Builder $query): Builder => $query->where(
                                            'estado',
                                            '!=',
                                            IntentoPafe::ESTADO_INCOMPLETO
                                        )
                                    )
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

                            Forms\Components\DatePicker::make('fecha_efectiva')
                                ->label('Fecha efectiva de evaluación')
                                ->native(false)
                                ->required(),

                            Forms\Components\Select::make('oficial_examinador_id')
                                ->label('Oficial examinador')
                                ->options(fn(): array => Oficial::query()
                                    ->with(['persona', 'grado'])
                                    ->get()
                                    ->sortBy(fn(Oficial $oficial): string => $oficial->persona->nombre_completo)
                                    ->mapWithKeys(fn(Oficial $oficial): array => [
                                        $oficial->id => "{$oficial->grado->nombre} — {$oficial->persona->nombre_completo}",
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),

                            Forms\Components\TextInput::make('dominadas')
                                ->label('Dominadas')
                                ->integer()
                                ->minValue(0)
                                ->suffix('rep.'),

                            Forms\Components\TextInput::make('abdominales')
                                ->label('Abdominales')
                                ->integer()
                                ->minValue(0)
                                ->suffix('rep.'),

                            Forms\Components\TextInput::make('carrera_2_millas')
                                ->label('Carrera de dos millas')
                                ->placeholder('14:49')
                                ->regex('/^\d{2}:[0-5]\d$/')
                                ->helperText('Usa mm:ss. Deja en blanco las pruebas que el cadete no completó.'),

                            Forms\Components\Textarea::make('observaciones')
                                ->label('Observaciones')
                                ->columnSpanFull(),
                        ])
                        ->action(function (JornadaPafe $record, array $data, Tables\Actions\Action $action): void {
                            $usuario = auth()->user();

                            abort_unless(
                                static::canViewAny() && ($usuario?->can('intentos_pafe.registrar') ?? false),
                                403
                            );

                            try {
                                $participacion = $record->participaciones()
                                    ->whereKey($data['participacion_id'])
                                    ->first();

                                if ($participacion === null) {
                                    throw ValidationException::withMessages([
                                        'participacion_id' => 'El cadete debe pertenecer a esta jornada.',
                                    ]);
                                }

                                $intento = app(RegistrarIntentoPafe::class)
                                    ->registrar($participacion, $usuario, $data);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Revisa los datos del intento')
                                    ->body($exception->validator->errors()->first())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title($intento->estado === IntentoPafe::ESTADO_INCOMPLETO
                                    ? 'Intento incompleto registrado'
                                    : "Nota calculada: {$intento->nota_final}. Pendiente de confirmación.")
                                ->send();
                        }),

                    Tables\Actions\Action::make('revisarIntentos')
                        ->label('Revisar intentos')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->visible(fn(): bool => static::canViewAny())
                        ->modalHeading('Intentos pendientes de confirmación')
                        ->modalContent(function (JornadaPafe $record): \Illuminate\Contracts\View\View {
                            abort_unless(static::canViewAny(), 403);

                            $intentos = IntentoPafe::query()
                                ->whereHas('participacion', fn(Builder $query): Builder =>
                                    $query->where('jornada_pafe_id', $record->id))
                                ->where('estado', IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION)
                                ->with([
                                    'participacion.cadete.persona',
                                    'examinador.persona',
                                    'resultados.pruebaFisica',
                                ])
                                ->orderByDesc('fecha_efectiva')
                                ->orderByDesc('id')
                                ->get();

                            return view('filament.pafe.intentos-pendientes', [
                                'intentos' => $intentos,
                            ]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Cerrar'),

                    Tables\Actions\Action::make('confirmarIntento')
                        ->label('Confirmar intento')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn(): bool => static::puedeConfirmarIntentos())
                        ->modalHeading('Confirmar resultado PAFE')
                        ->modalDescription('Coteja las marcas y los puntajes en Revisar intentos antes de confirmar.')
                        ->modalSubmitActionLabel('Confirmar resultado')
                        ->form([
                            Forms\Components\Select::make('intento_id')
                                ->label('Intento')
                                ->options(fn(JornadaPafe $record): array => IntentoPafe::query()
                                    ->whereHas('participacion', fn(Builder $query): Builder => $query
                                        ->where('jornada_pafe_id', $record->id)
                                        ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE))
                                    ->where('estado', IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION)
                                    ->whereNotNull('nota_final')
                                    ->with('participacion.cadete.persona')
                                    ->orderByDesc('fecha_efectiva')
                                    ->orderByDesc('id')
                                    ->get()
                                    ->mapWithKeys(fn(IntentoPafe $intento): array => [
                                        $intento->id => sprintf(
                                            '%s · %s · Nota %s',
                                            $intento->participacion->cadete->persona->nombre_completo,
                                            $intento->fecha_efectiva->format('d/m/Y'),
                                            $intento->nota_final
                                        ),
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (JornadaPafe $record, array $data, Tables\Actions\Action $action): void {
                            abort_unless(static::puedeConfirmarIntentos(), 403);

                            $usuarioId = auth()->id();

                            $confirmado = DB::transaction(function () use ($record, $data, $usuarioId): bool {
                                $participacion = $record->participaciones()
                                    ->whereHas('intentos', fn(Builder $query): Builder =>
                                        $query->whereKey($data['intento_id']))
                                    ->lockForUpdate()
                                    ->first();

                                if ($participacion?->estado !== ParticipacionPafe::ESTADO_PENDIENTE) {
                                    return false;
                                }

                                $intento = $participacion->intentos()
                                    ->whereKey($data['intento_id'])
                                    ->lockForUpdate()
                                    ->first();

                                if (
                                    $intento?->estado !== IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION
                                    || $intento->nota_final === null
                                    || $participacion->intentos()
                                        ->where('estado', IntentoPafe::ESTADO_CONFIRMADO)
                                        ->exists()
                                ) {
                                    return false;
                                }

                                $resultados = $intento->resultados()->with('pruebaFisica')->get();
                                $codigos = $resultados->pluck('pruebaFisica.codigo')->sort()->values()->all();

                                if (
                                    $codigos !== ['abdominales', 'carrera_2_millas', 'dominadas']
                                    || $resultados->contains(fn($resultado): bool => $resultado->puntaje === null)
                                ) {
                                    return false;
                                }

                                $intento->estado = IntentoPafe::ESTADO_CONFIRMADO;
                                $intento->confirmado_por_id = $usuarioId;
                                $intento->confirmado_en = now();
                                $intento->save();

                                $participacion->update(['estado' => ParticipacionPafe::ESTADO_EVALUADA]);

                                return true;
                            });

                            if (!$confirmado) {
                                Notification::make()
                                    ->warning()
                                    ->title('No se pudo confirmar el intento')
                                    ->body('Verifica que siga pendiente y tenga los tres puntajes calculados.')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Resultado PAFE confirmado')
                                ->send();
                        }),

                    Tables\Actions\Action::make('revocarConfirmacion')
                        ->label('Dejar sin efecto confirmación')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('warning')
                        ->visible(fn(): bool => static::puedeConfirmarIntentos())
                        ->modalHeading('Dejar sin efecto la confirmación PAFE')
                        ->modalSubmitActionLabel('Dejar sin efecto')
                        ->form([
                            Forms\Components\Select::make('intento_id')
                                ->label('Resultado confirmado')
                                ->options(fn(JornadaPafe $record): array => IntentoPafe::query()
                                    ->whereHas('participacion', fn(Builder $query): Builder =>
                                        $query->where('jornada_pafe_id', $record->id))
                                    ->where('estado', IntentoPafe::ESTADO_CONFIRMADO)
                                    ->with('participacion.cadete.persona')
                                    ->orderByDesc('fecha_efectiva')
                                    ->orderByDesc('id')
                                    ->get()
                                    ->mapWithKeys(fn(IntentoPafe $intento): array => [
                                        $intento->id => sprintf(
                                            '%s · %s · Nota %s',
                                            $intento->participacion->cadete->persona->nombre_completo,
                                            $intento->fecha_efectiva->format('d/m/Y'),
                                            $intento->nota_final
                                        ),
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),

                            Forms\Components\Textarea::make('motivo')
                                ->label('Motivo')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (JornadaPafe $record, array $data, Tables\Actions\Action $action): void {
                            abort_unless(static::puedeConfirmarIntentos(), 403);

                            $motivo = trim($data['motivo']);

                            if ($motivo === '') {
                                Notification::make()
                                    ->warning()
                                    ->title('Ingresa el motivo de la revocación')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            $revocado = DB::transaction(function () use ($record, $data, $motivo): bool {
                                $participacion = $record->participaciones()
                                    ->whereHas('intentos', fn(Builder $query): Builder =>
                                        $query->whereKey($data['intento_id']))
                                    ->lockForUpdate()
                                    ->first();

                                if ($participacion?->estado !== ParticipacionPafe::ESTADO_EVALUADA) {
                                    return false;
                                }

                                $intento = $participacion->intentos()
                                    ->whereKey($data['intento_id'])
                                    ->lockForUpdate()
                                    ->first();

                                if ($intento?->estado !== IntentoPafe::ESTADO_CONFIRMADO) {
                                    return false;
                                }

                                $intento->load('resultados.pruebaFisica');

                                $intento->historialCorrecciones()->create([
                                    'revocado_por_id' => auth()->id(),
                                    'revocado_en' => now(),
                                    'motivo' => $motivo,
                                    'resultado_anterior' => [
                                        'intento' => $intento->getRawOriginal(),
                                        'resultados' => $intento->resultados
                                            ->map(fn($resultado): array => [
                                                'prueba_fisica_pafe_id' => $resultado->prueba_fisica_pafe_id,
                                                'codigo' => $resultado->pruebaFisica->codigo,
                                                'marca' => $resultado->marca,
                                                'puntaje' => $resultado->puntaje,
                                            ])
                                            ->all(),
                                    ],
                                ]);

                                $intento->estado = IntentoPafe::ESTADO_CONFIRMACION_SIN_EFECTO;
                                $intento->confirmado_por_id = null;
                                $intento->confirmado_en = null;
                                $intento->save();

                                $participacion->update([
                                    'estado' => ParticipacionPafe::ESTADO_PENDIENTE,
                                ]);

                                return true;
                            });

                            if (!$revocado) {
                                Notification::make()
                                    ->warning()
                                    ->title('El resultado ya no está disponible para revocar')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Confirmación sin efecto')
                                ->body('El resultado anterior quedó guardado en el historial.')
                                ->send();
                        }),

                    Tables\Actions\Action::make('corregirIntento')
                        ->label('Corregir intento')
                        ->icon('heroicon-o-pencil-square')
                        ->visible(fn(): bool => static::canViewAny()
                            && (auth()->user()?->can('intentos_pafe.registrar') ?? false))
                        ->modalHeading('Corregir marcas PAFE')
                        ->modalSubmitActionLabel('Recalcular y enviar a confirmación')
                        ->form([
                            Forms\Components\Select::make('intento_id')
                                ->label('Intento con confirmación sin efecto')
                                ->options(fn(JornadaPafe $record): array => IntentoPafe::query()
                                    ->whereHas('participacion', fn(Builder $query): Builder => $query
                                        ->where('jornada_pafe_id', $record->id)
                                        ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE))
                                    ->where('estado', IntentoPafe::ESTADO_CONFIRMACION_SIN_EFECTO)
                                    ->with('participacion.cadete.persona')
                                    ->orderByDesc('fecha_efectiva')
                                    ->orderByDesc('id')
                                    ->get()
                                    ->mapWithKeys(fn(IntentoPafe $intento): array => [
                                        $intento->id => sprintf(
                                            '%s · %s',
                                            $intento->participacion->cadete->persona->nombre_completo,
                                            $intento->fecha_efectiva->format('d/m/Y')
                                        ),
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),

                            Forms\Components\TextInput::make('dominadas')
                                ->label('Dominadas')
                                ->integer()
                                ->minValue(0)
                                ->maxValue(4294967295)
                                ->required(),

                            Forms\Components\TextInput::make('abdominales')
                                ->label('Abdominales')
                                ->integer()
                                ->minValue(0)
                                ->maxValue(4294967295)
                                ->required(),

                            Forms\Components\TextInput::make('carrera_2_millas')
                                ->label('Carrera de dos millas')
                                ->placeholder('14:49')
                                ->regex('/^\d{2}:[0-5]\d$/D')
                                ->required(),
                        ])
                        ->action(function (JornadaPafe $record, array $data, Tables\Actions\Action $action): void {
                            abort_unless(
                                static::canViewAny()
                                && (auth()->user()?->can('intentos_pafe.registrar') ?? false),
                                403
                            );

                            try {
                                $intento = DB::transaction(function () use ($record, $data): IntentoPafe {
                                    $participacion = $record->participaciones()
                                        ->whereHas('intentos', fn(Builder $query): Builder =>
                                            $query->whereKey($data['intento_id']))
                                        ->lockForUpdate()
                                        ->first();

                                    if ($participacion?->estado !== ParticipacionPafe::ESTADO_PENDIENTE) {
                                        throw ValidationException::withMessages([
                                            'intento_id' => 'La participación ya no está disponible para corrección.',
                                        ]);
                                    }

                                    $intento = $participacion->intentos()
                                        ->whereKey($data['intento_id'])
                                        ->where('estado', IntentoPafe::ESTADO_CONFIRMACION_SIN_EFECTO)
                                        ->lockForUpdate()
                                        ->first();

                                    if ($intento === null) {
                                        throw ValidationException::withMessages([
                                            'intento_id' => 'El intento ya no está disponible para corrección.',
                                        ]);
                                    }

                                    [$minutos, $segundos] = explode(':', $data['carrera_2_millas']);
                                    $tiempo = (int) $minutos * 60 + (int) $segundos;

                                    if ($tiempo === 0) {
                                        throw ValidationException::withMessages([
                                            'carrera_2_millas' => 'El tiempo debe ser mayor que 00:00.',
                                        ]);
                                    }

                                    $marcas = [
                                        'dominadas' => (int) $data['dominadas'],
                                        'abdominales' => (int) $data['abdominales'],
                                        'carrera_2_millas' => $tiempo,
                                    ];

                                    $resultados = $intento->resultados()->with('pruebaFisica')->get();
                                    $codigos = $resultados->pluck('pruebaFisica.codigo')->sort()->values()->all();

                                    if ($codigos !== ['abdominales', 'carrera_2_millas', 'dominadas']) {
                                        throw ValidationException::withMessages([
                                            'intento_id' => 'El intento debe tener los tres resultados originales.',
                                        ]);
                                    }

                                    foreach ($resultados as $resultado) {
                                        $resultado->marca = $marcas[$resultado->pruebaFisica->codigo];
                                        $resultado->save();
                                    }

                                    $intento->estado = IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION;
                                    $intento->save();

                                    return app(CalcularResultadoPafe::class)->calcularYGuardar($intento);
                                });
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('No se pudo corregir el intento')
                                    ->body($exception->validator->errors()->first())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title("Nota recalculada: {$intento->nota_final}")
                                ->body('El intento quedó pendiente de confirmación.')
                                ->send();
                        }),

                    Tables\Actions\Action::make('imprimirBoleta')
                        ->label('Imprimir boleta')
                        ->icon('heroicon-o-printer')
                        ->visible(fn(): bool => static::canViewAny()
                            && (auth()->user()?->can('intentos_pafe.imprimir') ?? false))
                        ->modalSubmitActionLabel('Abrir PDF')
                        ->form([
                            Forms\Components\Select::make('intento_id')
                                ->label('Cadete')
                                ->options(fn(JornadaPafe $record): array => IntentoPafe::query()
                                    ->whereHas('participacion', fn(Builder $query): Builder =>
                                        $query->where('jornada_pafe_id', $record->id))
                                    ->where('estado', IntentoPafe::ESTADO_CONFIRMADO)
                                    ->with('participacion.cadete.persona')
                                    ->get()
                                    ->sortBy(fn(IntentoPafe $intento): string =>
                                        $intento->participacion->cadete->persona->nombre_completo)
                                    ->mapWithKeys(fn(IntentoPafe $intento): array => [
                                        $intento->id => $intento->participacion->cadete->persona->nombre_completo,
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (JornadaPafe $record, array $data) {
                            abort_unless(
                                static::canViewAny()
                                && (auth()->user()?->can('intentos_pafe.imprimir') ?? false),
                                403
                            );

                            $intento = IntentoPafe::query()
                                ->whereHas('participacion', fn(Builder $query): Builder =>
                                    $query->where('jornada_pafe_id', $record->id))
                                ->where('estado', IntentoPafe::ESTADO_CONFIRMADO)
                                ->findOrFail($data['intento_id']);

                            return redirect()->route('pafe.boleta', $intento);
                        }),

                ])
                    ->button()
                    ->label('Acciones')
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

    public static function puedeConfirmarIntentos(): bool
    {
        return static::canViewAny()
            && (auth()->user()?->getDirectPermissions()
                ->contains('name', 'intentos_pafe.confirmar') || (auth()->user()?->hasRole('superadministrador')) ?? false);
    }
}
