<?php

namespace App\Filament\Resources\PruebaFisicaPafeResource\Pages;

use App\Filament\Resources\PruebaFisicaPafeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPruebaFisicaPafe extends EditRecord
{
    protected static string $resource = PruebaFisicaPafeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
