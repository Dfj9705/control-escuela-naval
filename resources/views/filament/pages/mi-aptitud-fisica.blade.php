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

    <x-filament::section heading="Aptitud física">
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
