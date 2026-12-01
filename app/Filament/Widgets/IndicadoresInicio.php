<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MiAptitudFisica;
use App\Filament\Resources\CadeteResource;
use App\Filament\Resources\JornadaPafeResource;
use App\Filament\Resources\PelotonResource;
use App\Filament\Resources\PeriodoAcademicoResource;
use App\Filament\Resources\SancionDisciplinariaResource;
use App\Models\IntentoPafe;
use App\Models\ParticipacionPafe;
use App\Models\SancionDisciplinaria;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IndicadoresInicio extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $usuario = auth()->user();

        if (!$usuario) {
            return [];
        }

        $stats = [];

        if (MiAptitudFisica::canAccess()) {
            $cadete = $usuario->persona->cadete;
            $url = MiAptitudFisica::getUrl();
            $asignacion = $cadete->asignacionActual()->with(['semestre', 'periodoAcademico'])->first();

            $stats[] = Stat::make('Mi semestre', $asignacion?->semestre?->nombre ?? 'Sin asignación vigente')
                ->icon('heroicon-o-academic-cap')
                ->url($url);

            $ultimoIntento = $cadete->intentosPafe()
                ->where('intentos_pafe.estado', IntentoPafe::ESTADO_CONFIRMADO)
                ->orderByDesc('intentos_pafe.fecha_efectiva')
                ->orderByDesc('intentos_pafe.id')
                ->first(['intentos_pafe.fecha_efectiva', 'intentos_pafe.nota_final']);

            $stats[] = Stat::make('Mi última PAFE confirmada', $ultimoIntento?->nota_final ?? 'Sin nota disponible')
                ->description($ultimoIntento?->fecha_efectiva?->format('d/m/Y'))
                ->icon('heroicon-o-clipboard-document-check')
                ->url($url);

            if ($usuario->can('sanciones_disciplinarias.ver_propias') && $asignacion?->periodoAcademico) {
                $periodo = $asignacion->periodoAcademico;
                $stats[] = Stat::make('Mis deméritos confirmados', $cadete->totalDemeritosEnPeriodo($periodo))
                    ->description("Período {$periodo->anio} / {$periodo->numero}")
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url($url);
            }
        }

        if (PeriodoAcademicoResource::canViewAny()) {
            $periodos = PeriodoAcademicoResource::getEloquentQuery()
                ->where('activo', true)
                ->orderByDesc('anio')
                ->orderByDesc('numero')
                ->get();

            $stats[] = Stat::make('Períodos académicos activos', $periodos->count())
                ->description($periodos->map(fn ($periodo) => "{$periodo->anio} / {$periodo->numero}")->join(', '))
                ->icon('heroicon-o-calendar')
                ->url(PeriodoAcademicoResource::getUrl());
        }

        if (CadeteResource::canViewAny()) {
            $cadetes = CadeteResource::getEloquentQuery()->where('estado', 'activo');
            $url = CadeteResource::getUrl();
            $stats[] = Stat::make('Cadetes activos', (clone $cadetes)->count())
                ->icon('heroicon-o-user-group')
                ->url($url);

            if ($usuario->can('asignaciones.ver')) {
                $stats[] = Stat::make('Cadetes activos con semestre vigente', $cadetes->whereHas('asignacionActual')->count())
                    ->description('Asignados a un período activo')
                    ->icon('heroicon-o-academic-cap')
                    ->url($url);
            }
        }

        if (PelotonResource::canViewAny()) {
            $stats[] = Stat::make('Pelotones activos', PelotonResource::getEloquentQuery()->where('activo', true)->count())
                ->icon('heroicon-o-rectangle-group')
                ->url(PelotonResource::getUrl());
        }

        if (SancionDisciplinariaResource::canViewAny()) {
            $sanciones = SancionDisciplinariaResource::getEloquentQuery();
            $url = SancionDisciplinariaResource::getUrl();

            $stats[] = Stat::make('Sanciones pendientes de firma', (clone $sanciones)
                ->where('estado', SancionDisciplinaria::ESTADO_PENDIENTE_FIRMA)->count())
                ->icon('heroicon-o-pencil-square')
                ->url($url);

            $stats[] = Stat::make('Sanciones pendientes de confirmación', $sanciones
                ->where('estado', SancionDisciplinaria::ESTADO_PENDIENTE_CONFIRMACION)->count())
                ->icon('heroicon-o-clock')
                ->url($url);
        }

        if (JornadaPafeResource::canViewAny()) {
            $jornadas = JornadaPafeResource::getEloquentQuery();
            $url = JornadaPafeResource::getUrl();

            $stats[] = Stat::make('Jornadas PAFE programadas', (clone $jornadas)
                ->where('fecha_programada', '>=', today('America/Guatemala')->toDateString())->count())
                ->description('Desde hoy')
                ->icon('heroicon-o-calendar-days')
                ->url($url);

            if ($usuario->can('intentos_pafe.registrar')) {
                $stats[] = Stat::make('Participaciones PAFE sin evaluación completa', ParticipacionPafe::query()
                    ->whereIn('jornada_pafe_id', (clone $jornadas)->select('jornadas_pafe.id'))
                    ->where('estado', ParticipacionPafe::ESTADO_PENDIENTE)
                    ->whereDoesntHave('intentos', fn ($query) => $query->whereIn('estado', [
                        IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION,
                        IntentoPafe::ESTADO_CONFIRMADO,
                    ]))
                    ->count())
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url($url);
            }

            if ($usuario->can('intentos_pafe.confirmar')) {
                $stats[] = Stat::make('Intentos PAFE pendientes de confirmación', IntentoPafe::query()
                    ->whereHas('participacion', fn ($query) => $query
                        ->whereIn('jornada_pafe_id', $jornadas->select('jornadas_pafe.id')))
                    ->where('estado', IntentoPafe::ESTADO_PENDIENTE_CONFIRMACION)
                    ->count())
                    ->icon('heroicon-o-clock')
                    ->url($url);
            }
        }

        return $stats;
    }
}
