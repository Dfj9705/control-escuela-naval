<style>
    body { font-family: sans-serif; font-size: 9pt; }
    h1 { font-size: 14pt; }
    h2 { font-size: 11pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #aaa; padding: 4px; }
    th { background-color: #eee; }
    .nota { text-align: right; }
</style>

@php
    $bloques = array_chunk($reporte['columnas'], 10);
@endphp

@foreach ($reporte['cuadros'] as $cuadro)
    @foreach ($bloques ?: [[]] as $columnas)
        @if (! ($loop->first && $loop->parent->first))
            <pagebreak />
        @endif

        <h1>{{ $titulo }}</h1>
        <h2>
            {{ $cuadro['titulo'] }}
            @if (count($bloques) > 1)
                · Bloque {{ $loop->iteration }} de {{ count($bloques) }}
            @endif
        </h2>

        @if ($cuadro['filas'] === [])
            <p>No hay cadetes asignados a este semestre y período.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width: 25%;">Cadete</th>
                        @foreach ($columnas as $columna)
                            <th>{{ $columna['codigo'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cuadro['filas'] as $fila)
                        <tr>
                            <td>{{ $fila['cadete'] }}</td>
                            @foreach ($columnas as $columna)
                                <td class="nota">{{ $fila['celdas'][$columna['id']] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p>Pend. = nota pendiente · — = sin inscripción o evaluación configurada
                · Revisar = más de una inscripción en la asignatura</p>
        @endif
    @endforeach
@endforeach
