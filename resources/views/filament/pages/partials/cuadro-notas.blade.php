@if ($erroresEsquema !== [])
    <div class="mb-4" role="status">
        <p class="font-medium">
            Configuración pendiente para el cierre
        </p>

        <ul class="list-disc pl-5 text-sm">
            @foreach ($erroresEsquema as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@else
    <p class="mb-4 text-sm">Esquema de evaluación válido.</p>
@endif

<p class="mb-4 text-sm font-medium">
    {{ $listoParaAprobar
        ? 'Consolidado listo para aprobación'
        : 'Consolidado pendiente de completar' }}
</p>
@if ($evaluaciones->isEmpty())
    <p>Esta oferta todavía no tiene evaluaciones configuradas.</p>
@elseif ($inscripciones->isEmpty())
    <p>Esta oferta todavía no tiene cadetes inscritos.</p>
@else
@if (! $ponderacionesCompletas)
    <p class="mb-3 text-sm">
        Los aportes configurados suman {{ number_format($aporteTotal, 2) }} de 100 puntos.
        El cuadro muestra el acumulado disponible.
    </p>
@endif
    <div class="overflow-x-auto" tabindex="0" aria-label="Cuadro de notas">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th scope="col" class="px-3 py-2 text-left">Cadete</th>

                    @foreach ($evaluaciones as $evaluacion)
                        <th scope="col" class="px-3 py-2 text-right">
                            {{ $evaluacion->nombre }}
                            <span class="block font-normal text-gray-500">
                                Máximo {{ $evaluacion->punteo_maximo }}
                            </span>
                        </th>
                    @endforeach
                    <th scope="col" class="px-3 py-2 text-right">Acumulado</th>
<th scope="col" class="px-3 py-2 text-right">Nota preliminar</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($inscripciones as $inscripcion)
                    @php
                        $notas = $inscripcion->calificaciones
                            ->keyBy('evaluacion_curso_id');
                    @endphp

                    <tr class="border-b">
                        <th scope="row" class="px-3 py-2 text-left font-medium">
                            {{ $inscripcion->asignacionSemestre->cadete->persona->nombre_completo }}
                        </th>

                        @foreach ($evaluaciones as $evaluacion)
                            @php
                                $nota = $notas->get($evaluacion->id);
                            @endphp

                            <td class="px-3 py-2 text-right">
                                @if ($nota === null)
                                    <span class="text-gray-500">Pendiente</span>
                                @else
                                    {{ $nota->punteo_obtenido }}
                                @endif
                            </td>
                        @endforeach
                        @php
    $resultado = $consolidado[$inscripcion->id];
@endphp

<td class="px-3 py-2 text-right">
    {{ number_format($resultado['acumulado'], 2) }}
</td>

<td class="px-3 py-2 text-right">
    @if ($resultado['fuera_de_rango'] !== [])
        Revisar punteos: {{ implode(', ', $resultado['fuera_de_rango']) }}
    @elseif ($resultado['pendientes'] !== [])
        Pendiente: {{ implode(', ', $resultado['pendientes']) }}
    @elseif ($resultado['nota_preliminar'] === null)
        Revisar esquema
    @else
        {{ number_format($resultado['nota_preliminar'], 2) }}
    @endif
</td>
                    </tr>
                @endforeach

            </tbody>
        </table>
    </div>
@endif
