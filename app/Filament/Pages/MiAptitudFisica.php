<?php

namespace App\Filament\Pages;

use App\Models\Cadete;
use App\Models\IntentoPafe;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use App\Models\SancionDisciplinaria;

class MiAptitudFisica extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $view = 'filament.pages.mi-aptitud-fisica';

    protected static ?string $title = 'Mi expediente';
    protected static ?string $navigationIcon = 'heroicon-o-identification';

    public static function canAccess(): bool
    {
        return static::cadeteAutenticado() !== null;
    }

    protected static function cadeteAutenticado(): ?Cadete
    {
        $usuario = auth()->user();

        if (!$usuario?->hasRole('cadete') || !$usuario->can('mi_expediente.ver')) {
            return null;
        }

        return $usuario->persona?->cadete;
    }

    protected function getViewData(): array
    {
        $cadete = static::cadeteAutenticado();

        abort_if($cadete === null, 403);

        $cadete->loadMissing(['persona', 'grado']);

        $sanciones = auth()->user()->can('sanciones_disciplinarias.ver_propias')
            ? $cadete->sancionesDisciplinarias()
                ->where('estado', SancionDisciplinaria::ESTADO_CONFIRMADA)
                ->with('faltaDisciplinaria')
                ->orderByDesc('fecha_falta')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'sancionesPagina')
            : null;

        return [
            'cadete' => $cadete,
            'sanciones' => $sanciones,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $cadete = static::cadeteAutenticado();

                abort_if($cadete === null, 403);
                return $cadete->intentosPafe()
                    ->getQuery()
                    ->select('intentos_pafe.*')
                    ->where('intentos_pafe.estado', IntentoPafe::ESTADO_CONFIRMADO)
                    ->with('participacion.jornadaPafe.periodoAcademico');
            })
            ->defaultSort('fecha_efectiva', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('fecha_efectiva')
                    ->label('Fecha efectiva')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('participacion.jornadaPafe.periodoAcademico.anio')
                    ->label('Año'),

                Tables\Columns\TextColumn::make('participacion.jornadaPafe.periodoAcademico.numero')
                    ->label('Período'),

                Tables\Columns\TextColumn::make('nota_final')
                    ->label('Nota final'),
            ])
            ->actions([
                Tables\Actions\Action::make('verMarcas')
                    ->label('Ver marcas')
                    ->modalHeading('Resultados por prueba')
                    ->modalContent(fn(IntentoPafe $record): View => view(
                        'filament.pafe.detalle-intento-cadete',
                        ['intento' => $record->load('resultados.pruebaFisica')],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ])
            ->emptyStateHeading('Aún no tienes evaluaciones PAFE confirmadas');
    }
}
