<x-filament-panels::page>
    <x-filament::section heading="Información personal">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            @foreach ([
                'Nombre completo' => $cadete->persona->nombre_completo,
                'Catálogo' => $cadete->persona->catalogo,
                'Grado' => $cadete->grado?->nombre,
                'Fecha de nacimiento' => $cadete->persona->fecha_nacimiento?->format('d/m/Y'),
                'Correo electrónico' => $cadete->persona->correo_electronico,
                'Teléfono' => $cadete->persona->telefono,
            ] as $etiqueta => $valor)
                <div>
                    <dt class="font-semibold">{{ $etiqueta }}</dt>
                    <dd>{{ filled($valor) ? $valor : '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-filament::section>

    @if ($sanciones !== null)
        <x-filament::section heading="Sanciones disciplinarias">
            @if ($sanciones->isEmpty())
                <p class="text-sm">No tienes sanciones confirmadas en esta página.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b dark:border-gray-700">
                                <th scope="col" class="p-2">Fecha</th>
                                <th scope="col" class="p-2">Falta</th>
                                <th scope="col" class="p-2">Cantidad</th>
                                <th scope="col" class="p-2">Unidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sanciones as $sancion)
                                <tr class="border-b dark:border-gray-700">
                                    <td class="p-2">{{ $sancion->fecha_falta?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="p-2">{{ $sancion->faltaDisciplinaria?->descripcion ?? '—' }}</td>
                                    <td class="p-2">{{ $sancion->cantidad_aplicada ?? '—' }}</td>
                                    <td class="p-2">
                                        {{ match ($sancion->tipo_sancion) {
                                            'horas' => 'Horas',
                                            'demeritos' => 'Deméritos',
                                            'especial' => 'Especial',
                                            default => '—',
                                        } }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($sanciones->hasPages())
                <div class="mt-4">{{ $sanciones->links() }}</div>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section heading="Exámenes parciales">
    @if ($parciales->isEmpty())
        <p>Aún no tenés exámenes parciales calificados.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b">
                        <th scope="col" class="p-2 text-left">Asignatura</th>
                        <th scope="col" class="p-2 text-left">Período</th>
                        <th scope="col" class="p-2 text-left">Grupo</th>
                        <th scope="col" class="p-2 text-left">Evaluación</th>
                        <th scope="col" class="p-2 text-right">Punteo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($parciales as $calificacion)
                        @php
                            $evaluacion = $calificacion->evaluacionCurso;
                            $oferta = $calificacion->inscripcionCurso->ofertaCurso;
                            $periodo = $oferta->periodoAcademico;
                        @endphp

                        <tr class="border-b">
                            <th scope="row" class="p-2 text-left font-medium">
                                {{ $oferta->pensumCurso->curso->nombre }}
                            </th>
                            <td class="p-2">{{ $periodo->anio }}-{{ $periodo->numero }}</td>
                            <td class="p-2">{{ $oferta->grupo }}</td>
                            <td class="p-2">{{ $evaluacion->nombre }}</td>
                            <td class="p-2 text-right">
                                {{ $calificacion->punteo_obtenido }}
                                / {{ $evaluacion->punteo_maximo }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($parciales->hasPages())
            <div class="mt-4">{{ $parciales->links() }}</div>
        @endif
    @endif
</x-filament::section>

    <x-filament::section heading="Calificaciones finales">
    @if ($calificacionesFinales->isEmpty())
        <p>Aún no tenés calificaciones finales aprobadas.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b">
                        <th scope="col" class="p-2 text-left">Asignatura</th>
                        <th scope="col" class="p-2 text-left">Período</th>
                        <th scope="col" class="p-2 text-left">Grupo</th>
                        <th scope="col" class="p-2 text-right">Nota final</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($calificacionesFinales as $calificacion)
                        <tr class="border-b">
                            <th scope="row" class="p-2 text-left font-medium">
                                {{ $calificacion['curso'] }}
                            </th>
                            <td class="p-2">{{ $calificacion['periodo'] }}</td>
                            <td class="p-2">{{ $calificacion['grupo'] }}</td>
                            <td class="p-2 text-right">
                                {{ $calificacion['nota_final'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>

    <x-filament::section heading="Aptitud física">
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
