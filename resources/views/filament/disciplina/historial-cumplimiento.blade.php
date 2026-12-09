<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b">
                <th scope="col" class="p-2 text-left">Fecha de cumplimiento</th>
                <th scope="col" class="p-2 text-right">Horas</th>
                <th scope="col" class="p-2 text-left">Registrado por</th>
                <th scope="col" class="p-2 text-left">Observación</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cumplimientos as $cumplimiento)
                <tr class="border-b">
                    <td class="p-2">
                        {{ $cumplimiento->fecha_cumplimiento->format('d/m/Y') }}
                    </td>
                    <td class="p-2 text-right">{{ $cumplimiento->horas_cumplidas }}</td>
                    <td class="p-2">{{ $cumplimiento->registradoPor->name }}</td>
                    <td class="p-2">{{ $cumplimiento->observacion ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
