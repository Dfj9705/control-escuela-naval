<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PruebaFisicaPafeResource\Pages\ListPruebasFisicasPafe;
use App\Models\PruebaFisicaPafe;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PruebaFisicaPafeResource extends Resource
{
    protected static ?string $model = PruebaFisicaPafe::class;

    protected static ?string $navigationGroup = 'Aptitud física';
    protected static ?string $navigationLabel = 'Pruebas físicas';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $modelLabel = 'prueba física';
    protected static ?string $pluralModelLabel = 'pruebas físicas';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('superadministrador') || auth()->user()?->can('pruebas_fisicas_pafe.ver') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre')->label('Prueba'),
                Tables\Columns\TextColumn::make('unidad')->label('Unidad'),
                Tables\Columns\TextColumn::make('codigo')->label('Código'),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPruebasFisicasPafe::route('/'),
        ];
    }
}
