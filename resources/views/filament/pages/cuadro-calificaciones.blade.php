<x-filament-panels::page>
    <form wire:submit="consultar" class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="submit">
            Consultar
        </x-filament::button>
    </form>

    @if ($reporte !== null)

    @if ($reporte['cuadros'] !== [])
    <div class="flex flex-wrap gap-2">
        <x-filament::button type="button" wire:click="descargarExcel">
            Descargar Excel
        </x-filament::button>

        <x-filament::button type="button" wire:click="descargarPdf">
            Descargar PDF
        </x-filament::button>
    </div>
@endif
        @foreach ($reporte['cuadros'] as $cuadro)
            <x-filament::section :heading="$cuadro['titulo']">
                @if ($cuadro['filas'] === [])
                    <p>No hay cadetes asignados a este semestre y período.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th scope="col" class="p-2 text-left">Cadete</th>
                                    @foreach ($reporte['columnas'] as $columna)
                                        <th scope="col" class="p-2 text-right"
                                            title="{{ $columna['nombre'] }}">
                                            {{ $columna['codigo'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cuadro['filas'] as $fila)
                                    <tr class="border-b">
                                        <th scope="row" class="p-2 text-left font-medium">
                                            {{ $fila['cadete'] }}
                                        </th>
                                        @foreach ($reporte['columnas'] as $columna)
                                            <td class="p-2 text-right">
                                                {{ $fila['celdas'][$columna['id']] }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3 text-sm">
                        Pend. = nota pendiente · — = sin inscripción o evaluación configurada
                        · Revisar = más de una inscripción en la asignatura
                    </p>
                @endif
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
