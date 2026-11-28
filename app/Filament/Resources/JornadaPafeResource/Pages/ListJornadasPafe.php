<?php

namespace App\Filament\Resources\JornadaPafeResource\Pages;

use App\Filament\Resources\JornadaPafeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJornadasPafe extends ListRecords
{
    protected static string $resource = JornadaPafeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
