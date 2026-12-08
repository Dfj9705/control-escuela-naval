<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PensumResource\Pages;
use App\Filament\Resources\PensumResource\RelationManagers\PensumCursosRelationManager;
use App\Models\Pensum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class PensumResource extends Resource
{
    protected static ?string $model = Pensum::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Organización académica';

    protected static ?string $modelLabel = 'Pensum';

    protected static ?string $pluralModelLabel = 'Pensums';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nombre')
                ->label('Nombre del plan')
                ->required()
                ->maxLength(150),

            Forms\Components\TextInput::make('version')
                ->label('Versión')
                ->required()
                ->maxLength(50)
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn(Unique $rule, Forms\Get $get): Unique =>
                        $rule->where('nombre', $get('nombre')),
                )
                ->validationMessages([
                    'unique' => 'Ya existe esa versión para este plan de estudios.',
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->label('Plan de estudios')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('version')
                    ->label('Versión')
                    ->searchable(),

                Tables\Columns\IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->defaultSort('nombre')
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('activar')
                    ->label('Activar pensum')
                    ->icon('heroicon-o-check-circle')
                    ->authorize(fn(Pensum $record): bool => static::canEdit($record))
                    ->visible(fn(Pensum $record): bool => !$record->activo)
                    ->requiresConfirmation()
                    ->modalHeading('Activar versión del pensum')
                    ->modalDescription(
                        'La versión quedará disponible para programar ofertas. '
                        . 'Sus asignaturas quedarán en modo de consulta.'
                    )
                    ->action(function (Pensum $record): void {
                        if (!$record->pensumCursos()->exists()) {
                            Notification::make()
                                ->title('Agregá al menos una asignatura antes de activar el pensum')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->update(['activo' => true]);

                        Notification::make()
                            ->title('Pensum activado')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPensums::route('/'),
            'create' => Pages\CreatePensum::route('/create'),
            'edit' => Pages\EditPensum::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            PensumCursosRelationManager::class,
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('pensums.ver') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny()
            && (auth()->user()?->can('pensums.crear') ?? false);
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny()
            && (auth()->user()?->can('pensums.editar') ?? false);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
