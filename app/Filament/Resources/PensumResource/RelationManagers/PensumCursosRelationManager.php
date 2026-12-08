<?php

namespace App\Filament\Resources\PensumResource\RelationManagers;

use App\Filament\Resources\PensumResource;
use App\Models\Curso;
use App\Models\PensumCurso;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class PensumCursosRelationManager extends RelationManager
{
    protected static string $relationship = 'pensumCursos';

    protected static ?string $title = 'Asignaturas';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('semestre_id')
                ->label('Semestre')
                ->relationship('semestre', 'nombre')
                ->preload()
                ->required(),

            Forms\Components\Select::make('curso_id')
                ->label('Curso')
                ->relationship('curso', 'nombre')
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: 'pensum_cursos',
                    column: 'curso_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn(Unique $rule, Forms\Get $get): Unique =>
                        $rule
                            ->where('pensum_id', $this->getOwnerRecord()->getKey())
                            ->where('semestre_id', $get('semestre_id')),
                )
                ->validationMessages([
                    'unique' => 'Este curso ya está asignado a ese semestre del pensum.',
                ]),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('semestre.nombre')
                    ->label('Semestre')
                    ->sortable(),

                Tables\Columns\TextColumn::make('curso.nombre')
                    ->label('Curso')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('semestre_id')
                    ->label('Semestre')
                    ->relationship('semestre', 'nombre'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Agregar asignatura')
                    ->authorize(fn(): bool => $this->canModifyAssignments()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->authorize(fn(): bool => $this->canModifyAssignments()),

                Tables\Actions\DeleteAction::make()
                    ->label('Quitar del pensum')
                    ->recordTitle(fn(PensumCurso $record): string => $record->curso->nombre)
                    ->authorize(fn(): bool => $this->canModifyAssignments()),
            ]);
    }

    private function canModifyAssignments(): bool
    {
        $pensum = $this->getOwnerRecord();

        return PensumResource::canEdit($pensum) && !$pensum->activo;
    }
}
