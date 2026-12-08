@if ($evaluaciones->isEmpty())
    <p>Esta oferta todavía no tiene evaluaciones configuradas.</p>
@elseif ($inscripciones->isEmpty())
    <p>Esta oferta todavía no tiene cadetes inscritos.</p>
@else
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
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
