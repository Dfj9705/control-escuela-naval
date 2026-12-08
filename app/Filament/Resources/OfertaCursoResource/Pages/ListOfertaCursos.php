<?php

namespace App\Filament\Resources\OfertaCursoResource\Pages;

use App\Filament\Resources\OfertaCursoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOfertaCursos extends ListRecords
{
    protected static string $resource = OfertaCursoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
