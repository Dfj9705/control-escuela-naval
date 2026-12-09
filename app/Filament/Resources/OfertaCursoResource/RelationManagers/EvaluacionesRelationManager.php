<?php

namespace App\Filament\Resources\OfertaCursoResource\RelationManagers;

use App\Models\EvaluacionCurso;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class EvaluacionesRelationManager extends RelationManager
{
    protected static string $relationship = 'evaluaciones';

    protected static ?string $title = 'Evaluaciones';

    private const TIPOS = [
        EvaluacionCurso::TIPO_DIAGNOSTICO => 'Diagnóstico',
        EvaluacionCurso::TIPO_PARCIAL => 'Examen parcial',
        EvaluacionCurso::TIPO_ZONA => 'Zona',
        EvaluacionCurso::TIPO_FINAL => 'Examen final',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nombre')
                ->required()
                ->maxLength(150),

            Forms\Components\Select::make('tipo')
                ->options(self::TIPOS)
                ->in(array_keys(self::TIPOS))
                ->required()
                ->live(),

            Forms\Components\TextInput::make('numero')
                ->label('Número')
                ->required()
                ->integer()
                ->minValue(1)
                ->maxValue(fn(Get $get): int =>
                    $this->getOwnerRecord()->esquema_evaluacion === 'octavo_pendiente'
                    && $get('tipo') === EvaluacionCurso::TIPO_PARCIAL
                    ? 1
                    : 65535)
                ->unique(
                    table: 'evaluaciones_curso',
                    column: 'numero',
                    ignoreRecord: true,
                    modifyRuleUsing: fn(Unique $rule, Get $get): Unique =>
                        $rule
                            ->where('oferta_curso_id', $this->getOwnerRecord()->getKey())
                            ->where('tipo', $get('tipo')),
                )
                ->validationMessages([
                    'unique' => 'Ya existe una evaluación de ese tipo y número en esta oferta.',
                ]),

            Forms\Components\TextInput::make('punteo_maximo')
                ->label('Punteo máximo')
                ->required()
                ->numeric()
                ->minValue(0.01)
                ->maxValue(99999.99)
                ->rule('decimal:0,2')
                ->default(100),

            Forms\Components\TextInput::make('aporte_puntos')
                ->label('Aporte a la nota final')
                ->required()
                ->numeric()
                ->minValue(0)
                ->maxValue(fn(Get $get): int =>
                    $get('tipo') === EvaluacionCurso::TIPO_DIAGNOSTICO ? 0 : 100)
                ->rule('decimal:0,2')
                ->helperText('Los diagnósticos se registran con aporte de 0 puntos.')
                ->validationMessages([
                    'max' => 'Las evaluaciones de tipo diagnóstico deben registrarse con aporte de 0 puntos.',
                ]),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable(),

                Tables\Columns\TextColumn::make('tipo')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string =>
                        self::TIPOS[$state] ?? $state),

                Tables\Columns\TextColumn::make('numero')
                    ->label('N.º')
                    ->sortable(),

                Tables\Columns\TextColumn::make('punteo_maximo')
                    ->label('Punteo máximo'),

                Tables\Columns\TextColumn::make('aporte_puntos')
                    ->label('Aporte'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Agregar evaluación')
                    ->authorize(fn(): bool => $this->puedeConfigurar()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->authorize(fn(): bool => $this->puedeConfigurar()),
            ]);
    }

    private function puedeConfigurar(): bool
    {
        return auth()->user()?->can('evaluaciones_curso.configurar') ?? false;
    }
}
