<?php

namespace App\Filament\Resources\OfertaCursoResource\Pages;

use App\Filament\Resources\OfertaCursoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOfertaCurso extends EditRecord
{
    protected static string $resource = OfertaCursoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
