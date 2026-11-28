<?php

namespace App\Filament\Resources\JornadaPafeResource\Pages;

use App\Filament\Resources\JornadaPafeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJornadaPafe extends EditRecord
{
    protected static string $resource = JornadaPafeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
