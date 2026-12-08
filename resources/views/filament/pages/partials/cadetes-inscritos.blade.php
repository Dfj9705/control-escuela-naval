<div>
    @if ($inscripciones->isEmpty())
        <p>Esta oferta todavía no tiene cadetes inscritos.</p>
    @else
        <ul class="list-disc space-y-2 pl-5">
            @foreach ($inscripciones as $inscripcion)
                <li>
                    {{ $inscripcion->asignacionSemestre->cadete->persona->nombre_completo }}
                </li>
            @endforeach
        </ul>
    @endif
</div>
