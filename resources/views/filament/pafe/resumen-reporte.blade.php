<dl class="grid grid-cols-2 gap-4 text-sm">
    @foreach ([
        'Inscritos' => $inscritos,
        'Evaluados' => $evaluados,
        'Pendientes de confirmación' => $porConfirmar,
        'Pendientes de evaluación' => $pendientes,
    ] as $etiqueta => $cantidad)
        <div>
            <dt>{{ $etiqueta }}</dt>
            <dd class="text-xl font-semibold">{{ $cantidad }}</dd>
        </div>
    @endforeach
</dl>
