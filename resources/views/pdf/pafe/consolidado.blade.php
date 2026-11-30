<style>
    body { font-family: dejavusans, sans-serif; font-size: 8pt; }
    .encabezado { text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #94a3b8; padding: 4pt; vertical-align: top; }
    th { background-color: #e2e8f0; }
</style>

<div class="encabezado">
    @if ($escudo)
        <img src="{{ $escudo }}" width="48" alt="Escudo de la Escuela Naval">
    @endif
    <h2>Escuela Naval de Guatemala</h2>
    <h3>Consolidado de evaluaciones PAFE</h3>
    <p>Generado el {{ $fechaGeneracion->format('d/m/Y H:i') }} · Inscritos {{ count($filas) }}</p>
</div>

<table>
    <thead>
        <tr>
            <th>Período</th>
            <th>Jornada</th>
            <th>Catálogo</th>
            <th>Cadete</th>
            <th>Semestre</th>
            <th>Seguimiento</th>
            <th>Fecha efectiva</th>
            <th>Dominadas</th>
            <th>Abdominales</th>
            <th>Carrera</th>
            <th>Nota final</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($filas as $fila)
            <tr>
                @foreach ($fila as $valor)
                    <td>{{ $valor }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="11">No hay inscritos para los filtros aplicados.</td>
            </tr>
        @endforelse
    </tbody>
</table>
