@if ($filas->isEmpty())
    <p>El consolidado aprobado no contiene notas finales de curso inferiores a 70.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th scope="col" class="p-2 text-left">Cadete</th>
                    <th scope="col" class="p-2 text-right">Resultado</th>
                    <th scope="col" class="p-2 text-right">Nota sobre 100</th>
                    <th scope="col" class="p-2 text-right">Registro</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $fila)
                   <tr class="border-b">
    <th scope="row" class="p-2 text-left">{{ $fila['cadete'] }}</th>
    <td class="p-2">{{ $fila['resultado'] }}</td>
    <td class="p-2 text-right">{{ number_format($fila['nota_sobre_100'], 2) }}</td>
    <td class="p-2 text-right">{{ $fila['dias_arresto'] }}</td>
    <td class="p-2">
        {{ $fila['arresto_registrado'] ? 'Registrado' : 'Por registrar' }}
    </td>
</tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
