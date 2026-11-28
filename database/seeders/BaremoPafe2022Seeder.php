<?php

namespace Database\Seeders;

use App\Models\PruebaFisicaPafe;
use App\Models\VersionBaremoPafe;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class BaremoPafe2022Seeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/anexo_b_pafe_2022.xlsx');

        if (! is_file($ruta)) {
            throw new RuntimeException("Falta el archivo {$ruta}.");
        }

        // Nombre de hoja, código de prueba, categoría y fila de edades.
        $hojas = [
            ['dominadas masculino', 'dominadas', 'masculino', 5],
            ['dominadas femenino', 'dominadas', 'femenino', 3],
            ['abdominales masculino', 'abdominales', 'masculino', 3],
            ['abdominales femenino', 'abdominales', 'femenino', 3],
            ['carrera masculino', 'carrera_2_millas', 'masculino', 3],
            ['carrera femenino', 'carrera_2_millas', 'femenino', 3],
        ];

        $pruebas = PruebaFisicaPafe::query()->pluck('id', 'codigo');
        $lector = IOFactory::createReader('Xlsx');
        $lector->setReadDataOnly(true);
        $libro = $lector->load($ruta);
        $filas = [];

        try {
            $hojasPorNombre = [];

            foreach ($libro->getWorksheetIterator() as $hoja) {
                $hojasPorNombre[strtolower(trim($hoja->getTitle()))] = $hoja;
            }

            foreach ($hojas as [$nombre, $codigo, $categoria, $filaEdades]) {
                $hoja = $hojasPorNombre[$nombre]
                    ?? throw new RuntimeException("Falta la hoja {$nombre}.");

                $pruebaId = $pruebas[$codigo]
                    ?? throw new RuntimeException("Falta la prueba {$codigo} en el catálogo.");

                $columnasEdad = [];
                $ultimaColumna = Coordinate::columnIndexFromString(
                    $hoja->getHighestDataColumn($filaEdades)
                );

                for ($columna = 2; $columna <= $ultimaColumna; $columna++) {
                    $letra = Coordinate::stringFromColumnIndex($columna);

                    if ($nombre === 'carrera masculino' && $letra === 'AM') {
                        continue;
                    }

                    $edad = filter_var(
                        $hoja->getCell([$columna, $filaEdades])->getValue(),
                        FILTER_VALIDATE_INT
                    );

                    if ($edad === false || $edad < 18 || $edad > 65) {
                        continue;
                    }

                    if (in_array($edad, $columnasEdad, true)) {
                        throw new RuntimeException("Edad {$edad} duplicada en {$nombre}.");
                    }

                    $columnasEdad[$columna] = $edad;
                }

                if (count($columnasEdad) !== 48) {
                    throw new RuntimeException("Edades incompletas en {$nombre}.");
                }

                for ($fila = $filaEdades + 1; $fila <= $hoja->getHighestDataRow('A'); $fila++) {
                    $valorMarca = $hoja->getCell([1, $fila])->getValue();

                    if (! is_numeric($valorMarca)) {
                        continue;
                    }

                    $marca = $codigo === 'carrera_2_millas'
                        ? (int) round((float) $valorMarca * 86400)
                        : (int) $valorMarca;

                    foreach ($columnasEdad as $columna => $edad) {
                        $celda = $hoja->getCell([$columna, $fila]);
                        $valor = $celda->getValue();

                        if ($valor === null || $valor === '') {
                            continue;
                        }

                        $puntaje = filter_var($valor, FILTER_VALIDATE_INT);

                        if ($puntaje === false || $puntaje < 0) {
                            throw new RuntimeException(
                                "Puntaje inválido en {$nombre}!{$celda->getCoordinate()}."
                            );
                        }

                        $clave = "{$pruebaId}:{$categoria}:{$edad}:{$marca}";

                        if (isset($filas[$clave])) {
                            throw new RuntimeException(
                                "Marca duplicada en {$nombre}!{$celda->getCoordinate()}."
                            );
                        }

                        $filas[$clave] = [
                            'prueba_fisica_pafe_id' => $pruebaId,
                            'categoria' => $categoria,
                            'edad' => $edad,
                            'marca' => $marca,
                            'puntaje' => $puntaje,
                        ];
                    }
                }
            }
        } finally {
            $libro->disconnectWorksheets();
        }

        if (count($filas) !== 18991) {
            throw new RuntimeException(
                'Se esperaban 18,991 puntajes y se encontraron '.count($filas).'.'
            );
        }

        DB::transaction(function () use ($filas): void {
            $version = VersionBaremoPafe::firstOrCreate(
                ['vigente_desde' => '2022-10-28'],
                [
                    'nombre' => 'Anexo B PAFE 2022',
                    'documento_fuente' => 'anexo_b_pafe_2022.xlsx',
                ]
            );

            $version = VersionBaremoPafe::query()
                ->lockForUpdate()
                ->findOrFail($version->id);

            if ($version->documento_fuente !== 'anexo_b_pafe_2022.xlsx') {
                throw new RuntimeException('La fecha de vigencia pertenece a otro baremo.');
            }

            $existentes = $version->escalas()->get([
                'prueba_fisica_pafe_id', 'categoria', 'edad', 'marca', 'puntaje',
            ]);

            if ($existentes->isNotEmpty()) {
                if ($existentes->count() !== count($filas)) {
                    throw new RuntimeException('La carga existente tiene un total diferente.');
                }

                foreach ($existentes as $escala) {
                    $clave = "{$escala->prueba_fisica_pafe_id}:{$escala->categoria}:{$escala->edad}:{$escala->marca}";

                    if (($filas[$clave]['puntaje'] ?? null) !== $escala->puntaje) {
                        throw new RuntimeException("El baremo cargado difiere en {$clave}.");
                    }
                }

                return;
            }

            $ahora = now();

            foreach (array_chunk($filas, 500) as $lote) {
                $registros = [];

                foreach ($lote as $fila) {
                    $registros[] = $fila + [
                        'version_baremo_pafe_id' => $version->id,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ];
                }

                DB::table('escalas_puntuacion_pafe')->insert($registros);
            }
        });
    }
}
