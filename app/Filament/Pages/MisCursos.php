<?php

namespace App\Filament\Pages;

use App\Models\OfertaCurso;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use App\Models\CalificacionCurso;
use App\Models\EvaluacionCurso;
use App\Models\InscripcionCurso;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use App\Services\Academico\ValidadorEsquemaEvaluacion;

class MisCursos extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Organización académica';

    protected static ?string $navigationLabel = 'Mis cursos';

    protected static ?string $title = 'Mis cursos';

    protected static string $view = 'filament.pages.mis-cursos';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('instructor') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OfertaCurso::query()
                ->where('instructor_user_id', auth()->id())
                ->with([
                    'pensumCurso.curso',
                    'pensumCurso.semestre',
                    'periodoAcademico',
                ])
                ->withCount('inscripciones'))
            ->columns([
                Tables\Columns\TextColumn::make('pensumCurso.curso.nombre')
                    ->label('Asignatura')
                    ->searchable(),

                Tables\Columns\TextColumn::make('periodoAcademico.anio')
                    ->label('Período')
                    ->formatStateUsing(fn(OfertaCurso $record): string =>
                        "{$record->periodoAcademico->anio}-{$record->periodoAcademico->numero}"),

                Tables\Columns\TextColumn::make('pensumCurso.semestre.nombre')
                    ->label('Semestre'),

                Tables\Columns\TextColumn::make('grupo')
                    ->label('Grupo'),

                Tables\Columns\TextColumn::make('inscripciones_count')
                    ->label('Inscritos'),
            ])
            ->actions([

                Tables\Actions\Action::make('verInscritos')
                    ->label('Ver inscritos')
                    ->icon('heroicon-o-users')
                    ->modalHeading('Cadetes inscritos')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(function (OfertaCurso $record): View {
                        abort_unless(
                            static::canAccess()
                            && (int) $record->instructor_user_id === (int) auth()->id(),
                            403
                        );

                        $inscripciones = $record->inscripciones()
                            ->with('asignacionSemestre.cadete.persona')
                            ->get()
                            ->sortBy('asignacionSemestre.cadete.persona.nombre_completo');

                        return view('filament.pages.partials.cadetes-inscritos', [
                            'inscripciones' => $inscripciones,
                        ]);
                    }),

                Tables\Actions\ActionGroup::make([

                    $this->registrarNotaAction(),
                    $this->verCuadroNotasAction(),

                ])->label('Notas')
                    ->button(),
            ]);
    }

    private function registrarNotaAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('registrarNota')
            ->label('Registrar nota')
            ->icon('heroicon-o-pencil-square')
            ->modalHeading('Registrar nota')
            ->modalSubmitActionLabel('Guardar nota')
            ->form(fn(OfertaCurso $record): array => [
                Forms\Components\Select::make('evaluacion_curso_id')
                    ->label('Evaluación')
                    ->options(fn(): array => $record->evaluaciones()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->searchable()
                    ->required()
                    ->live(),

                Forms\Components\Select::make('inscripcion_curso_id')
                    ->label('Cadete')
                    ->options(fn(): array => $record->inscripciones()
                        ->with('asignacionSemestre.cadete.persona')
                        ->get()
                        ->sortBy('asignacionSemestre.cadete.persona.nombre_completo')
                        ->mapWithKeys(fn(InscripcionCurso $inscripcion): array => [
                            $inscripcion->id =>
                                $inscripcion->asignacionSemestre->cadete->persona->nombre_completo
                                . " · Cadete #{$inscripcion->asignacionSemestre->cadete_id}",
                        ])
                        ->all())
                    ->searchable()
                    ->required()
                    ->live(),

                Forms\Components\Placeholder::make('nota_actual')
                    ->label('Nota registrada')
                    ->content(function (Get $get) use ($record): string {
                        $evaluacion = $record->evaluaciones()
                            ->find($get('evaluacion_curso_id'));

                        if ($evaluacion === null || blank($get('inscripcion_curso_id'))) {
                            return 'Seleccioná la evaluación y el cadete.';
                        }

                        $punteo = $evaluacion->calificaciones()
                            ->where('inscripcion_curso_id', $get('inscripcion_curso_id'))
                            ->value('punteo_obtenido');

                        return $punteo === null
                            ? "Pendiente · Máximo {$evaluacion->punteo_maximo}"
                            : "{$punteo} de {$evaluacion->punteo_maximo}";
                    }),

                Forms\Components\TextInput::make('punteo_obtenido')
                    ->label('Punteo obtenido')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(fn(Get $get): ?float =>
                        $record->evaluaciones()
                            ->find($get('evaluacion_curso_id'))
                                ?->punteo_maximo !== null
                        ? (float) $record->evaluaciones()
                            ->find($get('evaluacion_curso_id'))
                            ->punteo_maximo
                        : null)
                    ->rule('decimal:0,2'),
            ])
            ->action(function (OfertaCurso $record, array $data, Tables\Actions\Action $action): void {
                $error = $this->guardarNota($record, $data);

                if ($error !== null) {
                    Notification::make()->title($error)->danger()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->title('Nota guardada')->success()->send();
            });
    }

    private function guardarNota(OfertaCurso $record, array $data): ?string
    {
        return DB::transaction(function () use ($record, $data): ?string {
            abort_unless(static::canAccess(), 403);

            $oferta = OfertaCurso::query()
                ->where('instructor_user_id', auth()->id())
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            /** @var EvaluacionCurso|null $evaluacion */
            $evaluacion = $oferta->evaluaciones()
                ->lockForUpdate()
                ->find($data['evaluacion_curso_id']);

            $inscripcion = $oferta->inscripciones()
                ->find($data['inscripcion_curso_id']);

            if ($evaluacion === null || $inscripcion === null) {
                return 'La evaluación y el cadete deben pertenecer a esta oferta.';
            }

            $punteo = $data['punteo_obtenido'];

            if ($punteo < 0 || $punteo > $evaluacion->punteo_maximo) {
                return "El punteo debe estar entre 0 y {$evaluacion->punteo_maximo}.";
            }

            CalificacionCurso::updateOrCreate(
                [
                    'evaluacion_curso_id' => $evaluacion->id,
                    'inscripcion_curso_id' => $inscripcion->id,
                ],
                [
                    'oferta_curso_id' => $oferta->id,
                    'punteo_obtenido' => $punteo,
                ],
            );

            return null;
        });
    }

    private function verCuadroNotasAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('verCuadroNotas')
            ->label('Ver cuadro de notas')
            ->icon('heroicon-o-table-cells')
            ->modalHeading('Cuadro de notas del grupo')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->modalContent(function (OfertaCurso $record): View {
                abort_unless(static::canAccess(), 403);

                $oferta = OfertaCurso::query()
                    ->where('instructor_user_id', auth()->id())
                    ->findOrFail($record->getKey());

                return view(
                    'filament.pages.partials.cuadro-notas',
                    app(ConsolidadoOfertaCurso::class)->preparar($oferta),
                );

                $evaluaciones = $oferta->evaluaciones()
                    ->orderBy('numero')
                    ->orderBy('id')
                    ->get();

                $erroresEsquema = app(ValidadorEsquemaEvaluacion::class)
                    ->errores($oferta, $evaluaciones);

                $inscripciones = $oferta->inscripciones()
                    ->with(['asignacionSemestre.cadete.persona', 'calificaciones'])
                    ->get()
                    ->sortBy('asignacionSemestre.cadete.persona.nombre_completo', SORT_NATURAL | SORT_FLAG_CASE);
                $evaluacionesPonderadas = $evaluaciones->filter(
                    fn(EvaluacionCurso $evaluacion): bool => (float) $evaluacion->aporte_puntos > 0
                );

                $aporteTotalCentavos = $evaluacionesPonderadas->sum(
                    fn(EvaluacionCurso $evaluacion): int =>
                        (int) round((float) $evaluacion->aporte_puntos * 100)
                );

                $ponderacionesCompletas = $aporteTotalCentavos === 10000;

                $consolidado = $inscripciones->mapWithKeys(
                    function (InscripcionCurso $inscripcion) use ($evaluacionesPonderadas, $ponderacionesCompletas): array {
                        $notas = $inscripcion->calificaciones->keyBy('evaluacion_curso_id');
                        $acumulado = 0.0;
                        $pendientes = 0;
                        $fueraDeRango = 0;

                        foreach ($evaluacionesPonderadas as $evaluacion) {
                            $nota = $notas->get($evaluacion->id);

                            if ($nota === null) {
                                $pendientes++;
                                continue;
                            }

                            $punteo = (float) $nota->punteo_obtenido;
                            $maximo = (float) $evaluacion->punteo_maximo;

                            if ($maximo <= 0 || $punteo < 0 || $punteo > $maximo) {
                                $fueraDeRango++;
                                continue;
                            }

                            $acumulado += ($punteo / $maximo) * (float) $evaluacion->aporte_puntos;
                        }

                        return [
                            $inscripcion->id => [
                                'acumulado' => $acumulado,
                                'pendientes' => $pendientes,
                                'fuera_de_rango' => $fueraDeRango,
                                'nota_preliminar' => $ponderacionesCompletas
                                    && $pendientes === 0
                                    && $fueraDeRango === 0
                                    ? $acumulado
                                    : null,
                            ],
                        ];
                    }
                );
                return view('filament.pages.partials.cuadro-notas', [
                    'evaluaciones' => $evaluaciones,
                    'inscripciones' => $inscripciones,
                    'consolidado' => $consolidado,
                    'aporteTotal' => $aporteTotalCentavos / 100,
                    'ponderacionesCompletas' => $ponderacionesCompletas,
                    'erroresEsquema' => $erroresEsquema,
                ]);
            });
    }
}
