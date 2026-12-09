<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SancionDisciplinariaResource\Pages;
use App\Models\Cadete;
use App\Models\FaltaDisciplinaria;
use App\Models\Persona;
use App\Models\SancionDisciplinaria;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
class SancionDisciplinariaResource extends Resource
{
    protected static ?string $model = SancionDisciplinaria::class;

    protected static ?string $navigationIcon =
        'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup =
        'Gestión disciplinaria';

    protected static ?string $navigationLabel =
        'Sanciones disciplinarias';

    protected static ?string $modelLabel =
        'Sanción disciplinaria';

    protected static ?string $pluralModelLabel =
        'Sanciones disciplinarias';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(
            'sanciones_disciplinarias.ver'
        ) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can(
            'sanciones_disciplinarias.crear'
        ) ?? false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }


    public static function canView($record): bool
    {
        return auth()->user()?->can(
            'sanciones_disciplinarias.ver'
        ) ?? false;
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Información de la falta')
                ->schema([
                    Forms\Components\Select::make('cadete_id')
                        ->label('Cadete')
                        ->options(
                            fn() => Cadete::query()
                                ->where('estado', 'activo')
                                ->with('persona')
                                ->get()
                                ->mapWithKeys(fn(Cadete $cadete) => [
                                    $cadete->id =>
                                        $cadete->persona?->nombre_completo
                                        ?? "Cadete #{$cadete->id}",
                                ])
                                ->all()
                        )
                        ->searchable()
                        ->required(),

                    Forms\Components\Select::make('falta_disciplinaria_id')
                        ->label('Falta disciplinaria')
                        ->options(
                            fn() => FaltaDisciplinaria::query()
                                ->where('activo', true)
                                ->where('version_reglamento', '2026')
                                ->whereIn('tipo', ['leve', 'grave'])
                                ->orderBy('tipo')
                                ->orderBy('numeral')
                                ->get()
                                ->mapWithKeys(fn($falta) => [
                                    $falta->id =>
                                        ucfirst($falta->tipo)
                                        . " #{$falta->numeral} - "
                                        . $falta->descripcion,
                                ])
                                ->all()
                        )
                        ->searchable()
                        ->required(),

                    Forms\Components\Select::make('responsable_id')
                        ->label('Responsable de imponer la sanción')
                        ->options(
                            fn() => Persona::query()
                                ->orderBy('primer_nombre')
                                ->get()
                                ->mapWithKeys(fn(Persona $persona) => [
                                    $persona->id =>
                                        $persona->nombre_completo,
                                ])
                                ->all()
                        )
                        ->searchable()
                        ->required(),

                    Forms\Components\DatePicker::make('fecha_falta')
                        ->label('Fecha de la falta')
                        ->default(today())
                        ->maxDate(today())
                        ->required(),

                    Forms\Components\Textarea::make('descripcion_hechos')
                        ->label('Descripción de los hechos')
                        ->rows(4)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->withSum(
                'cumplimientos as total_horas_cumplidas',
                'horas_cumplidas',
            ))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('No.')
                    ->sortable(),

                Tables\Columns\TextColumn::make(
                    'cadete.persona.nombre_completo'
                )
                    ->label('Cadete')
                    ->searchable(),

                Tables\Columns\TextColumn::make(
                    'faltaDisciplinaria.descripcion'
                )
                    ->label('Falta')
                    ->limit(60)
                    ->wrap(),

                Tables\Columns\TextColumn::make('fecha_falta')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cantidad_aplicada')
                    ->label('Cantidad'),

                Tables\Columns\TextColumn::make('tipo_sancion')
                    ->label('Unidad'),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),

                Tables\Columns\TextColumn::make('total_horas_cumplidas')
                    ->label('Horas cumplidas')
                    ->state(fn(SancionDisciplinaria $record): ?int =>
                        static::admiteCumplimientoPorHoras($record)
                        ? (int) $record->total_horas_cumplidas
                        : null)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('saldo_horas')
                    ->label('Saldo (h)')
                    ->state(fn(SancionDisciplinaria $record): ?int =>
                        static::admiteCumplimientoPorHoras($record)
                        ? max(0, $record->cantidad_aplicada - (int) $record->total_horas_cumplidas)
                        : null)
                    ->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')

            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Ver detalle')
                    ->icon('heroicon-o-eye'),

                static::registrarCumplimientoAction(),

                Tables\Actions\Action::make('verCumplimiento')
                    ->label('Ver cumplimiento')
                    ->icon('heroicon-o-clock')
                    ->authorize(fn(SancionDisciplinaria $record): bool => static::canView($record))
                    ->visible(fn(SancionDisciplinaria $record): bool =>
                        (int) $record->total_horas_cumplidas > 0)
                    ->modalHeading('Historial de cumplimiento')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(function (SancionDisciplinaria $record) {
                        abort_unless(static::canView($record), 403);

                        return view('filament.disciplina.historial-cumplimiento', [
                            'cumplimientos' => $record->cumplimientos()
                                ->with('registradoPor')
                                ->orderByDesc('fecha_cumplimiento')
                                ->orderByDesc('id')
                                ->get(),
                        ]);
                    }),
            ])

            ->bulkActions([]);
    }


    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSancionDisciplinarias::route('/'),
            'create' => Pages\CreateSancionDisciplinaria::route('/create'),
            'view' => Pages\ViewSancionDisciplinaria::route('/{record}'),
        ];
    }


    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            \Filament\Infolists\Components\Section::make(
                'Información disciplinaria'
            )
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make(
                        'cadete.persona.nombre_completo'
                    )->label('Cadete'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'faltaDisciplinaria.descripcion'
                    )->label('Falta disciplinaria')
                        ->columnSpanFull(),

                    \Filament\Infolists\Components\TextEntry::make(
                        'responsable.nombre_completo'
                    )->label('Responsable'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'fecha_falta'
                    )->label('Fecha de la falta')
                        ->date('d/m/Y'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'descripcion_hechos'
                    )->label('Descripción de los hechos')
                        ->placeholder('Sin observaciones')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            \Filament\Infolists\Components\Section::make(
                'Sanción y seguimiento'
            )
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make(
                        'cantidad_aplicada'
                    )->label('Cantidad'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'tipo_sancion'
                    )->label('Unidad'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'estado'
                    )->label('Estado')
                        ->badge(),

                    \Filament\Infolists\Components\TextEntry::make(
                        'registradoPor.name'
                    )->label('Registrado por'),

                    \Filament\Infolists\Components\TextEntry::make(
                        'created_at'
                    )->label('Fecha de registro')
                        ->dateTime('d/m/Y H:i'),
                ])
                ->columns(2),

            \Filament\Infolists\Components\TextEntry::make(
                'confirmadoPor.name'
            )
                ->label('Confirmado por')
                ->placeholder('Sin confirmar'),

            \Filament\Infolists\Components\TextEntry::make(
                'confirmado_at'
            )
                ->label('Fecha de confirmación')
                ->dateTime('d/m/Y H:i')
                ->placeholder('Sin confirmar'),


            \Filament\Infolists\Components\TextEntry::make(
                'motivo_anulacion'
            )
                ->label('Motivo de anulación')
                ->columnSpanFull()
                ->visible(
                    fn($record): bool =>
                        $record->estado === SancionDisciplinaria::ESTADO_ANULADA
                ),

            \Filament\Infolists\Components\TextEntry::make(
                'anuladoPor.name'
            )
                ->label('Anulado por')
                ->visible(
                    fn($record): bool =>
                        $record->estado === SancionDisciplinaria::ESTADO_ANULADA
                ),

            \Filament\Infolists\Components\TextEntry::make(
                'anulado_at'
            )
                ->label('Fecha de anulación')
                ->dateTime('d/m/Y H:i')
                ->visible(
                    fn($record): bool =>
                        $record->estado === SancionDisciplinaria::ESTADO_ANULADA
                ),
        ]);
    }


    private static function registrarCumplimientoAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('registrarCumplimiento')
            ->label('Registrar cumplimiento')
            ->icon('heroicon-o-check-circle')
            ->authorize(fn(): bool =>
                auth()->user()?->can('sanciones_disciplinarias.registrar_cumplimiento')
                ?? false)
            ->visible(fn(SancionDisciplinaria $record): bool =>
                static::admiteCumplimientoPorHoras($record))
            ->form(fn(SancionDisciplinaria $record): array => [
                Forms\Components\Placeholder::make('saldo_actual')
                    ->label('Horas pendientes')
                    ->content(fn(): string => (string) max(
                        0,
                        $record->cantidad_aplicada
                        - (int) $record->cumplimientos()->sum('horas_cumplidas'),
                    )),

                Forms\Components\DatePicker::make('fecha_cumplimiento')
                    ->label('Fecha de cumplimiento')
                    ->default(today())
                    ->maxDate(today())
                    ->required(),

                Forms\Components\TextInput::make('horas_cumplidas')
                    ->label('Horas cumplidas')
                    ->integer()
                    ->minValue(1)
                    ->required(),

                Forms\Components\Textarea::make('observacion')
                    ->label('Observación')
                    ->maxLength(1000),
            ])
            ->action(function (SancionDisciplinaria $record, array $data, Tables\Actions\Action $action, ): void {
                abort_unless(
                    auth()->user()?->can('sanciones_disciplinarias.registrar_cumplimiento'),
                    403,
                );

                $error = DB::transaction(function () use ($record, $data): ?string {
                    $sancion = SancionDisciplinaria::query()
                        ->lockForUpdate()
                        ->findOrFail($record->getKey());

                    if (!static::admiteCumplimientoPorHoras($sancion)) {
                        return 'La sanción debe estar confirmada y ser de horas o deméritos.';
                    }

                    $horas = (int) $data['horas_cumplidas'];
                    $saldo = $sancion->cantidad_aplicada
                        - (int) $sancion->cumplimientos()->sum('horas_cumplidas');

                    if ($horas > $saldo) {
                        return 'Las horas ingresadas superan el saldo pendiente de '
                            . max(0, $saldo) . ' horas.';
                    }

                    $sancion->cumplimientos()->create([
                        'fecha_cumplimiento' => $data['fecha_cumplimiento'],
                        'horas_cumplidas' => $horas,
                        'registrado_por' => auth()->id(),
                        'observacion' => $data['observacion'] ?? null,
                    ]);

                    return null;
                });

                if ($error !== null) {
                    Notification::make()->title($error)->warning()->send();
                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Cumplimiento registrado')
                    ->success()
                    ->send();
            });
    }

    private static function admiteCumplimientoPorHoras(
        SancionDisciplinaria $sancion,
    ): bool {
        return $sancion->estaConfirmada()
            && in_array($sancion->tipo_sancion, [
                SancionDisciplinaria::TIPO_HORAS,
                SancionDisciplinaria::TIPO_DEMERITOS,
            ], true);
    }

}
