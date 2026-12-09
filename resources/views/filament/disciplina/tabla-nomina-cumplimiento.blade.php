@if ($jornada !== null)
    <p><strong>Jornada del {{ \Illuminate\Support\Carbon::parse($jornada)->format('d/m/Y') }}</strong></p>
@endif

<p>Saldo consultado el {{ $fechaGeneracion->format('d/m/Y H:i') }}</p>

@if ($filas->isEmpty())
    <p>
    {{ $jornada === null
        ? 'No hay sanciones confirmadas con horas pendientes.'
        : 'No hay sanciones confirmadas programadas para esta jornada.' }}
</p>
@else
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b">
                <th scope="col" class="p-2 text-left">Sanción</th>
                <th scope="col" class="p-2 text-left">Cadete</th>
                <th scope="col" class="p-2 text-left">Falta</th>
                <th scope="col" class="p-2 text-left">Tipo</th>
                <th scope="col" class="p-2 text-right">Total (h)</th>
                <th scope="col" class="p-2 text-right">Cumplidas (h)</th>
                @if ($jornada !== null)
    <th scope="col" class="p-2 text-right">Programadas (h)</th>
    <th scope="col" class="p-2 text-right">Acreditadas en la jornada (h)</th>
@endif
                <th scope="col" class="p-2 text-right">Saldo actual (h)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $fila)
                <tr class="border-b">
                    <td class="p-2">#{{ $fila['id'] }}</td>
                    <td class="p-2">{{ $fila['cadete'] }}</td>
                    <td class="p-2">{{ $fila['falta'] }}</td>
                    <td class="p-2">{{ $fila['tipo'] }}</td>
                    <td class="p-2 text-right">{{ $fila['total'] }}</td>
                    <td class="p-2 text-right">{{ $fila['cumplidas'] }}</td>
                    @if ($jornada !== null)
    <td class="p-2 text-right">{{ $fila['programadas'] }}</td>
    <td class="p-2 text-right">{{ $fila['cumplidas_jornada'] }}</td>
@endif
                    <td class="p-2 text-right">{{ $fila['saldo'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
