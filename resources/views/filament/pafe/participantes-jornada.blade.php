<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead>
            <tr class="border-b dark:border-gray-700">
                <th scope="col" class="p-2">Cadete</th>
                <th scope="col" class="p-2">Estado</th>
                <th scope="col" class="p-2">Motivo pendiente</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($participaciones as $participacion)
                <tr class="border-b dark:border-gray-700">
                    <td class="p-2">{{ $participacion->cadete->persona->nombre_completo }}</td>
                    <td class="p-2">{{ ucfirst($participacion->estado) }}</td>
                    <td class="p-2">
                        {{ match ($participacion->motivo_pendiente) {
                            'ausencia' => 'Ausencia',
                            'rebajo_medico' => 'Rebajo médico',
                            default => '—',
                        } }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="p-2">Esta jornada aún no tiene participantes.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
