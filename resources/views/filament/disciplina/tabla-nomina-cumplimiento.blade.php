<p>Saldo consultado el {{ $fechaGeneracion->format('d/m/Y H:i') }}</p>

@if ($filas->isEmpty())
    <p>No hay sanciones confirmadas con horas pendientes.</p>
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
                <th scope="col" class="p-2 text-right">Saldo (h)</th>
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
                    <td class="p-2 text-right">{{ $fila['saldo'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
