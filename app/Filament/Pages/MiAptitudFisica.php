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
use App\Models\InscripcionCurso;
use App\Models\CalificacionCurso;
use App\Models\EvaluacionCurso;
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

        $calificacionesFinales = InscripcionCurso::query()
            ->whereHas('asignacionSemestre', fn(Builder $query): Builder =>
                $query->where('cadete_id', $cadete->getKey()))
            ->whereHas('ofertaCurso', fn(Builder $query): Builder =>
                $query->whereNotNull('consolidado_aprobado_at'))
            ->with([
                'ofertaCurso.pensumCurso.curso',
                'ofertaCurso.periodoAcademico',
            ])
            ->get()
            ->map(function (InscripcionCurso $inscripcion) use ($cadete): ?array {
                $oferta = $inscripcion->ofertaCurso;
                $periodo = $oferta->periodoAcademico;

                $resultado = collect($oferta->consolidado_aprobado['resultados'] ?? [])
                    ->first(fn(array $fila): bool =>
                        (int) $fila['inscripcion_curso_id'] === (int) $inscripcion->id
                        && (int) $fila['cadete_id'] === (int) $cadete->getKey());

                if ($resultado === null) {
                    return null;
                }

                return [
                    'curso' => $oferta->pensumCurso->curso->nombre,
                    'periodo' => "{$periodo->anio}-{$periodo->numero}",
                    'grupo' => $oferta->grupo,
                    'nota_final' => $resultado['nota_final'],
                    'aprobado_at' => $oferta->consolidado_aprobado_at,
                ];
            })
            ->filter()
            ->sortByDesc('aprobado_at')
            ->values();

        $parciales = CalificacionCurso::query()
            ->whereHas(
                'inscripcionCurso.asignacionSemestre',
                fn(Builder $query): Builder =>
                    $query->where('cadete_id', $cadete->getKey()),
            )
            ->whereHas(
                'evaluacionCurso',
                fn(Builder $query): Builder =>
                    $query->where('tipo', EvaluacionCurso::TIPO_PARCIAL),
            )
            ->with([
                'evaluacionCurso',
                'inscripcionCurso.ofertaCurso.pensumCurso.curso',
                'inscripcionCurso.ofertaCurso.periodoAcademico',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'parcialesPagina');

        return [
            'cadete' => $cadete,
            'sanciones' => $sanciones,
            'calificacionesFinales' => $calificacionesFinales,
            'parciales' => $parciales,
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
