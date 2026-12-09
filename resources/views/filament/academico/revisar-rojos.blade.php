@if ($filas->isEmpty())
    <p>El consolidado aprobado no contiene notas finales de curso inferiores a 70.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th scope="col" class="p-2 text-left">Cadete</th>
                    <th scope="col" class="p-2 text-right">Nota final del curso</th>
                    <th scope="col" class="p-2 text-right">Examen final</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $fila)
                    <tr class="border-b">
                        <th scope="row" class="p-2 text-left font-medium">
                            {{ $fila['cadete'] }}
                        </th>
                        <td class="p-2 text-right">{{ $fila['nota_final'] }}</td>
                        <td class="p-2 text-right">{{ $fila['examen_final'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
