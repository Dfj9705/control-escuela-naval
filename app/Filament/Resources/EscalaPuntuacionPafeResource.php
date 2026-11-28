<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EscalaPuntuacionPafeResource\Pages\ListEscalasPuntuacionPafe;
use App\Models\EscalaPuntuacionPafe;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EscalaPuntuacionPafeResource extends Resource
{
    protected static ?string $model = EscalaPuntuacionPafe::class;

    protected static ?string $navigationGroup = 'Aptitud física';
    protected static ?string $navigationLabel = 'Escalas de puntuación';
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';
    protected static ?string $modelLabel = 'escala de puntuación';
    protected static ?string $pluralModelLabel = 'escalas de puntuación';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('pruebas_fisicas_pafe.ver') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('versionBaremo.nombre')
                    ->label('Baremo'),
                Tables\Columns\TextColumn::make('pruebaFisica.nombre')
                    ->label('Prueba'),
                Tables\Columns\TextColumn::make('categoria')
                    ->label('Género')
                    ->formatStateUsing(fn(string $state): string => ucfirst($state)),
                Tables\Columns\TextColumn::make('edad')
                    ->label('Edad')
                    ->sortable(),
                Tables\Columns\TextColumn::make('marca')
                    ->label('Marca')
                    ->formatStateUsing(function (int $state, EscalaPuntuacionPafe $record): string {
                        if ($record->pruebaFisica->unidad === 'segundos') {
                            return sprintf('%02d:%02d', intdiv($state, 60), $state % 60);
                        }

                        return "{$state} rep.";
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('puntaje')
                    ->label('Puntos')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('version_baremo_pafe_id')
                    ->label('Baremo')
                    ->relationship('versionBaremo', 'nombre'),
                Tables\Filters\SelectFilter::make('prueba_fisica_pafe_id')
                    ->label('Prueba')
                    ->relationship('pruebaFisica', 'nombre'),
                Tables\Filters\SelectFilter::make('categoria')
                    ->label('Género')
                    ->options([
                        'masculino' => 'Masculino',
                        'femenino' => 'Femenino',
                    ]),
                Tables\Filters\SelectFilter::make('edad')
                    ->label('Edad')
                    ->options(array_combine(range(18, 65), range(18, 65))),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEscalasPuntuacionPafe::route('/'),
        ];
    }
}
