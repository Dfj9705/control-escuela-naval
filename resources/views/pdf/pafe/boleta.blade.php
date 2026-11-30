<style>
    body { font-family: dejavusans, sans-serif; font-size: 10pt; }
    .encabezado, .firma { text-align: center; }
    .resultados { width: 100%; border-collapse: collapse; margin-top: 12pt; }
    .resultados th, .resultados td { border: 1px solid #555; padding: 6pt; }
    .firma { margin-top: 40pt; }
</style>

@php
    $cadete = $intento->participacion->cadete;
    $examinador = $intento->examinador;
    $resultados = $intento->resultados->keyBy(
        fn ($resultado) => $resultado->pruebaFisica->codigo
    );
@endphp

<div class="encabezado">
    @if (! empty($escudo))
        <img src="{{ $escudo }}" width="65" alt="Escudo de la Escuela Naval">
    @endif
    <h2>Escuela Naval de Guatemala</h2>
    <h3>Hoja de calificación PAFE rutinaria</h3>
</div>

<p>
    <strong>Cadete:</strong> {{ $cadete->persona->nombre_completo }}<br>
    <strong>Grado:</strong> {{ $cadete->grado?->nombre ?? '—' }}<br>
    <strong>Catálogo:</strong> {{ $cadete->persona->catalogo ?? '—' }}<br>
    <strong>Edad en la evaluación:</strong> {{ $intento->edad_cumplida }} años<br>
    <strong>Fecha efectiva:</strong> {{ $intento->fecha_efectiva->format('d/m/Y') }}
</p>

<p>
    <strong>Peso:</strong> {{ $intento->peso_libras !== null ? $intento->peso_libras . ' lb' : '—' }}<br>
    <strong>Estatura:</strong> {{ $intento->estatura_metros !== null ? $intento->estatura_metros . ' m' : '—' }}<br>
    <strong>Perfil biofísico:</strong> {{ $intento->perfil_biofisico ?? '—' }}<br>
    <strong>IMC:</strong> {{ $intento->imc ?? '—' }}
</p>

<table class="resultados">
    <thead>
        <tr>
            <th>Prueba</th>
            <th>Marca</th>
            <th>Puntaje</th>
        </tr>
    </thead>
    <tbody>
        @foreach (['dominadas', 'abdominales', 'carrera_2_millas'] as $codigo)
            @php
                $resultado = $resultados->get($codigo);
                $marca = $codigo === 'carrera_2_millas'
                    ? sprintf('%02d:%02d', intdiv($resultado->marca, 60), $resultado->marca % 60)
                    : $resultado->marca . ' rep.';
            @endphp
            <tr>
                <td>{{ $resultado->pruebaFisica->nombre }}</td>
                <td>{{ $marca }}</td>
                <td>{{ $resultado->puntaje }}</td>
            </tr>
        @endforeach
        <tr>
            <th colspan="2">Nota final</th>
            <th>{{ $intento->nota_final }}</th>
        </tr>
    </tbody>
</table>

@if (filled($intento->observaciones))
    <p><strong>Observaciones:</strong> {{ $intento->observaciones }}</p>
@endif

<table style="width: 100%; margin-top: 40pt; page-break-inside: avoid;">
    <tr>
        <td style="width: 50%; text-align: center; vertical-align: top;">
            _________________________________<br>
            {{ $examinador->grado?->nombre }} <br> {{ $examinador->persona->nombre_completo }}<br>
            <strong>Oficial examinador</strong>
        </td>
        <td style="width: 50%; text-align: center; vertical-align: top;">
            _________________________________<br>
            {{ $cadete->grado?->nombre }} <br> {{ $cadete->persona->nombre_completo }}<br>
            <strong>Cadete examinado</strong>
        </td>
    </tr>
</table>
