<div class="space-y-4">
    @forelse ($intentos as $intento)
        <div class="rounded-lg border p-3 text-sm dark:border-gray-700">
            <p class="font-semibold">
                {{ $intento->participacion->cadete->persona->nombre_completo }}
            </p>

            <p>
                {{ $intento->fecha_efectiva->format('d/m/Y') }}
                · Examinador {{ $intento->examinador->persona->nombre_completo }}
            </p>

            @php
                $resultados = $intento->resultados->keyBy(
                    fn ($resultado) => $resultado->pruebaFisica->codigo
                );
            @endphp

            <ul class="mt-2 space-y-1">
                @foreach (['dominadas', 'abdominales', 'carrera_2_millas'] as $codigo)
                    @php
                        $resultado = $resultados->get($codigo);
                    @endphp

                    @if ($resultado)
                        <li>
                            <strong>{{ $resultado->pruebaFisica->nombre }}</strong>
                            {{ $codigo === 'carrera_2_millas'
                                ? sprintf('%02d:%02d', intdiv($resultado->marca, 60), $resultado->marca % 60)
                                : $resultado->marca . ' rep.' }}
                            · {{ $resultado->puntaje ?? 'Sin calcular' }}
                        </li>
                    @endif
                @endforeach
            </ul>

            <p class="mt-2">
                <strong>Nota final</strong> {{ $intento->nota_final ?? 'Sin calcular' }}
            </p>

            @if (filled($intento->observaciones))
                <p class="mt-1"><strong>Observaciones</strong> {{ $intento->observaciones }}</p>
            @endif
        </div>
    @empty
        <p>Esta jornada no tiene intentos pendientes de confirmación.</p>
    @endforelse
</div>
