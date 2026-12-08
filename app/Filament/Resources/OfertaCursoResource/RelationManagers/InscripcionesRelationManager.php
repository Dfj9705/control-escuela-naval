<?php

namespace App\Filament\Resources\OfertaCursoResource\RelationManagers;

use App\Models\AsignacionSemestre;
use App\Models\InscripcionCurso;
use App\Models\OfertaCurso;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InscripcionesRelationManager extends RelationManager
{
    protected static string $relationship = 'inscripciones';

    protected static ?string $title = 'Inscripciones';

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('asignacion_semestre_id')
                ->label('Cadete')
                ->options(fn(): array => $this->asignacionesDelSemestre()
                    ->whereNotIn(
                        'id',
                        $this->inscripcionesDeLaAsignatura()
                            ->select('asignacion_semestre_id')
                    )
                    ->with('cadete.persona')
                    ->get()
                    ->sortBy('cadete.persona.nombre_completo')
                    ->mapWithKeys(fn(AsignacionSemestre $asignacion): array => [
                        $asignacion->id => $asignacion->cadete->persona->nombre_completo
                            . " · Catálogo #{$asignacion->cadete->persona->catalogo}",
                    ])
                    ->all())
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('asignacionSemestre.cadete.persona.nombre_completo')
                    ->label('Cadete'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha de inscripción')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Inscribir cadete')
                    ->authorize(fn(): bool => auth()->user()?->can('inscripciones_curso.crear') ?? false)
                    ->createAnother(false)
                    ->using(fn(array $data): InscripcionCurso =>
                        $this->inscribir((int) $data['asignacion_semestre_id'])),
            ]);
    }

    private function asignacionesDelSemestre(): Builder
    {
        $oferta = $this->getOwnerRecord();

        return AsignacionSemestre::query()
            ->where('periodo_academico_id', $oferta->periodo_academico_id)
            ->where('semestre_id', $oferta->pensumCurso->semestre_id);
    }

    private function inscripcionesDeLaAsignatura(): Builder
    {
        $oferta = $this->getOwnerRecord();

        return InscripcionCurso::query()
            ->whereHas('ofertaCurso', fn(Builder $query): Builder => $query
                ->where('periodo_academico_id', $oferta->periodo_academico_id)
                ->where('pensum_curso_id', $oferta->pensum_curso_id));
    }

    private function inscribir(int $asignacionId): InscripcionCurso
    {
        abort_unless(auth()->user()?->can('inscripciones_curso.crear'), 403);

        return DB::transaction(function () use ($asignacionId): InscripcionCurso {
            /** @var OfertaCurso $oferta */
            $oferta = $this->getOwnerRecord();

            $asignacion = $this->asignacionesDelSemestre()
                ->lockForUpdate()
                ->find($asignacionId);

            if ($asignacion === null) {
                throw ValidationException::withMessages([
                    'asignacion_semestre_id' => 'El cadete debe pertenecer al período y semestre de esta oferta.',
                ]);
            }

            if (
                $this->inscripcionesDeLaAsignatura()
                    ->where('asignacion_semestre_id', $asignacion->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'asignacion_semestre_id' => 'El cadete ya está inscrito en un grupo de esta asignatura.',
                ]);
            }

            return $oferta->inscripciones()->create([
                'asignacion_semestre_id' => $asignacion->id,
            ]);
        });
    }
}
