<div class="space-y-2 text-sm">
    @if ($ultima)
        <p>
            <strong>Última nota confirmada</strong>
            {{ $ultima->nota_final }} · {{ $ultima->fecha_efectiva->format('d/m/Y') }}
        </p>

        @if ($anterior)
            <p>
                <strong>Nota anterior</strong>
                {{ $anterior->nota_final }} · {{ $anterior->fecha_efectiva->format('d/m/Y') }}
            </p>

            <p>
                <strong>Variación</strong>
                {{ sprintf('%+.4f', (float) $ultima->nota_final - (float) $anterior->nota_final) }}
                puntos
            </p>

            @php
    $escala = max(100, ceil(max(
        (float) $anterior->nota_final,
        (float) $ultima->nota_final,
    ) / 10) * 10);

    $barras = [
        ['etiqueta' => 'Nota anterior', 'intento' => $anterior],
        ['etiqueta' => 'Última nota', 'intento' => $ultima],
    ];
@endphp

<figure class="mt-4 space-y-3">
    <figcaption class="font-semibold">Comparación de notas PAFE</figcaption>

    @foreach ($barras as $barra)
        @php
            $intento = $barra['intento'];
            $ancho = 100 * (float) $intento->nota_final / $escala;
        @endphp

        <div>
            <div class="flex justify-between gap-3">
                <span>
                    {{ $barra['etiqueta'] }}
                    · {{ $intento->fecha_efectiva->format('d/m/Y') }}
                </span>
                <strong>{{ $intento->nota_final }}</strong>
            </div>

            <div aria-hidden="true" class="mt-1 h-3 overflow-hidden rounded bg-gray-200 dark:bg-gray-700">
                <div style="width: {{ $ancho }}%; height: 100%; background-color: #2563eb;"></div>
            </div>
        </div>
    @endforeach

    <div class="flex justify-between text-xs">
        <span>0</span>
        <span>{{ $escala }} puntos</span>
    </div>
</figure>


        @else
            <p>Se necesitan dos evaluaciones confirmadas para calcular la variación.</p>
        @endif
    @else
        <p>El historial consultado no tiene evaluaciones confirmadas.</p>
    @endif
</div>
