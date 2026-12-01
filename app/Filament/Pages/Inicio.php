<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\IndicadoresInicio;
use Filament\Pages\Dashboard as FilamentDashboard;
use Filament\Widgets\AccountWidget;

class Inicio extends FilamentDashboard
{
    protected static ?string $title = 'Inicio';

    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            IndicadoresInicio::class,
        ];
    }
}
