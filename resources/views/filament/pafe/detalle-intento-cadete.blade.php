@php
    $resultados = $intento->resultados->keyBy(
        fn ($resultado) => $resultado->pruebaFisica->codigo
    );

    $pruebas = [
        'dominadas' => 'Dominadas',
        'abdominales' => 'Abdominales',
        'carrera_2_millas' => 'Carrera de dos millas',
    ];
@endphp

<table class="w-full text-left text-sm">
    <thead>
        <tr class="border-b dark:border-gray-700">
            <th scope="col" class="p-2">Prueba</th>
            <th scope="col" class="p-2">Marca</th>
            <th scope="col" class="p-2">Puntaje</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($pruebas as $codigo => $nombre)
            @php
                $resultado = $resultados->get($codigo);
                $marca = match (true) {
                    $resultado === null => 'Sin marca',
                    $codigo === 'carrera_2_millas' => sprintf(
                        '%02d:%02d',
                        intdiv($resultado->marca, 60),
                        $resultado->marca % 60,
                    ),
                    default => $resultado->marca . ' rep.',
                };
            @endphp
            <tr class="border-b dark:border-gray-700">
                <td class="p-2">{{ $nombre }}</td>
                <td class="p-2">{{ $marca }}</td>
                <td class="p-2">{{ $resultado?->puntaje ?? '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
