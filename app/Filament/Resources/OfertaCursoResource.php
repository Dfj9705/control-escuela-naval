<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OfertaCursoResource\Pages;
use App\Filament\Resources\OfertaCursoResource\RelationManagers;
use App\Filament\Resources\OfertaCursoResource\RelationManagers\EvaluacionesRelationManager;
use App\Filament\Resources\OfertaCursoResource\RelationManagers\InscripcionesRelationManager;
use App\Models\OfertaCurso;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Models\Pensum;
use App\Models\PensumCurso;
use App\Models\PeriodoAcademico;
use App\Models\Semestre;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use App\Services\Academico\ConsolidadoOfertaCurso;
use Illuminate\Contracts\View\View;
use Filament\Actions\StaticAction;
use App\Models\EvaluacionCurso;

class OfertaCursoResource extends Resource
{
    protected static ?string $model = OfertaCurso::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Organización académica';

    protected static ?string $modelLabel = 'Oferta de curso';

    protected static ?string $pluralModelLabel = 'Ofertas de cursos';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('periodo_academico_id')
                ->label('Período académico')
                ->options(fn(): array => PeriodoAcademico::query()
                    ->orderByDesc('anio')
                    ->orderByDesc('numero')
                    ->get()
                    ->mapWithKeys(fn(PeriodoAcademico $periodo): array => [
                        $periodo->id => "{$periodo->anio}-{$periodo->numero}",
                    ])
                    ->all())
                ->searchable()
                ->required()
                ->disabledOn('edit'),

            Forms\Components\Select::make('pensum_id')
                ->label('Pensum')
                ->options(fn(): array => Pensum::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get()
                    ->mapWithKeys(fn(Pensum $pensum): array => [
                        $pensum->id => "{$pensum->nombre} — {$pensum->version}",
                    ])
                    ->all())
                ->searchable()
                ->required()
                ->visibleOn('create')
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('semestre_id', null);
                    $set('pensum_curso_id', null);
                }),

            Forms\Components\Select::make('semestre_id')
                ->label('Semestre')
                ->options(fn(Get $get): array => Semestre::query()
                    ->whereIn('id', PensumCurso::query()
                        ->select('semestre_id')
                        ->where('pensum_id', $get('pensum_id')))
                    ->orderBy('numero')
                    ->pluck('nombre', 'id')
                    ->all())
                ->required()
                ->visibleOn('create')
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(fn(Set $set) => $set('pensum_curso_id', null)),

            Forms\Components\Select::make('pensum_curso_id')
                ->label('Asignatura')
                ->options(fn(Get $get): array => PensumCurso::query()
                    ->with('curso')
                    ->where('pensum_id', $get('pensum_id'))
                    ->where('semestre_id', $get('semestre_id'))
                    ->whereHas('pensum', fn($query) => $query->where('activo', true))
                    ->whereHas('curso', fn($query) => $query->where('activo', true))
                    ->get()
                    ->sortBy('curso.nombre')
                    ->mapWithKeys(fn(PensumCurso $asignatura): array => [
                        $asignatura->id => $asignatura->curso->nombre,
                    ])
                    ->all())
                ->searchable()
                ->required()
                ->visibleOn('create'),

            Forms\Components\Placeholder::make('asignatura_actual')
                ->label('Asignatura del pensum')
                ->content(function (?OfertaCurso $record): string {
                    $asignatura = $record?->pensumCurso;

                    if (!$asignatura) {
                        return '';
                    }

                    return "{$asignatura->curso->nombre} — {$asignatura->semestre->nombre}"
                        . " · {$asignatura->pensum->nombre} ({$asignatura->pensum->version})";
                })
                ->visibleOn('edit'),

            Forms\Components\TextInput::make('grupo')
                ->label('Grupo')
                ->required()
                ->maxLength(50)
                ->unique(
                    table: 'ofertas_curso',
                    column: 'grupo',
                    ignoreRecord: true,
                    modifyRuleUsing: fn(Unique $rule, Get $get, ?OfertaCurso $record): Unique =>
                        $rule
                            ->where('pensum_curso_id', $record?->pensum_curso_id ?? $get('pensum_curso_id'))
                            ->where('periodo_academico_id', $record?->periodo_academico_id ?? $get('periodo_academico_id')),
                )
                ->validationMessages([
                    'unique' => 'Ya existe una oferta para esta asignatura, período y grupo.',
                ]),

            Forms\Components\Select::make('esquema_evaluacion')
                ->label('Esquema de evaluación')
                ->options(OfertaCurso::ESQUEMAS_EVALUACION)
                ->in(array_keys(OfertaCurso::ESQUEMAS_EVALUACION))
                ->helperText('Seleccioná el esquema que Jefatura aplicará a esta oferta.'),

            Forms\Components\Select::make('instructor_user_id')
                ->label('Instructor responsable')
                ->options(fn(): array => User::role('instructor')
                    ->with('persona')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn(User $usuario): array => [
                        $usuario->id => $usuario->persona?->nombre_completo ?: $usuario->name,
                    ])
                    ->all())
                ->searchable()
                ->rule(fn(Forms\Components\Select $component) =>
                    Rule::in(array_keys($component->getOptions())))
                ->validationMessages([
                    'in' => 'Seleccioná una cuenta que tenga el rol de instructor.',
                ]),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pensumCurso.curso.nombre')
                    ->label('Asignatura')
                    ->searchable(),

                Tables\Columns\TextColumn::make('pensumCurso.pensum.version')
                    ->label('Versión del pensum'),

                Tables\Columns\TextColumn::make('pensumCurso.semestre.nombre')
                    ->label('Semestre'),

                Tables\Columns\TextColumn::make('periodoAcademico.anio')
                    ->label('Período')
                    ->formatStateUsing(fn(OfertaCurso $record): string =>
                        "{$record->periodoAcademico->anio}-{$record->periodoAcademico->numero}"),

                Tables\Columns\TextColumn::make('grupo')
                    ->label('Grupo'),

                Tables\Columns\TextColumn::make('instructor.name')
                    ->label('Instructor')
                    ->formatStateUsing(fn(OfertaCurso $record): string =>
                        $record->instructor?->persona?->nombre_completo
                        ?: $record->instructor?->name
                        ?: 'Sin asignar')
                    ->placeholder('Sin asignar'),

                Tables\Columns\TextColumn::make('consolidado_aprobado_at')
                    ->label('Consolidado aprobado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Pendiente'),
            ])
            ->modifyQueryUsing(fn($query) => $query->with('instructor.persona'))
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('revisarConsolidado')
                    ->label('Revisar consolidado')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->authorize(fn(): bool =>
                        auth()->user()?->can('consolidados_curso.revisar') ?? false)
                    ->modalHeading('Revisión del consolidado')
                    ->modalWidth('7xl')
                    ->modalSubmitAction(
                        function (StaticAction $action, OfertaCurso $record): StaticAction|false {
                            $puedeAprobar = $record->consolidado_aprobado_at === null
                                && (auth()->user()?->can('consolidados_curso.aprobar') ?? false);

                            return $puedeAprobar ? $action : false;
                        }
                    )
                    ->modalSubmitActionLabel('Aprobar consolidado')
                    ->action(function (OfertaCurso $record, Tables\Actions\Action $action, ): void {
                        $error = app(ConsolidadoOfertaCurso::class)->aprobar(
                            $record,
                            auth()->user(),
                        );

                        if ($error !== null) {
                            Notification::make()->title($error)->warning()->send();
                            $action->halt();
                            return;
                        }

                        Notification::make()
                            ->title('Consolidado aprobado')
                            ->success()
                            ->send();
                    })
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(function (OfertaCurso $record): View {
                        abort_unless(auth()->user()?->can('consolidados_curso.revisar'), 403);

                        return view(
                            'filament.pages.partials.cuadro-notas',
                            app(ConsolidadoOfertaCurso::class)->preparar($record),
                        );
                    }),

                Tables\Actions\Action::make('revisarRojos')
                    ->label('Revisar rojos')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->authorize(fn(): bool =>
                        auth()->user()?->can('consolidados_curso.revisar') ?? false)
                    ->visible(fn(OfertaCurso $record): bool =>
                        $record->consolidado_aprobado_at !== null)
                    ->modalHeading('Cursos reprobados para revisión')
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(function (OfertaCurso $record): View {
                        abort_unless(auth()->user()?->can('consolidados_curso.revisar'), 403);

                        $oferta = OfertaCurso::query()
                            ->whereNotNull('consolidado_aprobado_at')
                            ->findOrFail($record->getKey());

                        $copia = $oferta->consolidado_aprobado ?? [];

                        $examenFinal = collect($copia['evaluaciones'] ?? [])
                            ->first(fn(array $evaluacion): bool =>
                                $evaluacion['tipo'] === EvaluacionCurso::TIPO_FINAL);

                        $resultados = collect($copia['resultados'] ?? [])
                            ->filter(fn(array $fila): bool =>
                                is_numeric($fila['nota_final'] ?? null)
                                && (float) $fila['nota_final'] < 70);

                        $inscripciones = $oferta->inscripciones()
                            ->whereIn('id', $resultados->pluck('inscripcion_curso_id')->all())
                            ->with('asignacionSemestre.cadete.persona')
                            ->get()
                            ->keyBy('id');

                        $filas = $resultados->map(function (array $resultado) use ($inscripciones, $examenFinal, ): array {
                            $inscripcionId = $resultado['inscripcion_curso_id'];
                            $inscripcion = $inscripciones->get($inscripcionId);
                            $cadete = $inscripcion?->asignacionSemestre?->cadete;

                            $punteo = $examenFinal === null
                                ? null
                                : ($resultado['punteos'][$examenFinal['id']] ?? null);

                            return [
                                'cadete' => $cadete?->persona?->nombre_completo
                                    ?? "Inscripción #{$inscripcionId}",
                                'nota_final' => $resultado['nota_final'],
                                'examen_final' => $punteo === null
                                    ? '—'
                                    : "{$punteo} / {$examenFinal['punteo_maximo']}",
                            ];
                        })->sortBy('cadete', SORT_NATURAL | SORT_FLAG_CASE)->values();

                        return view('filament.academico.revisar-rojos', [
                            'filas' => $filas,
                        ]);
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            InscripcionesRelationManager::class,
            EvaluacionesRelationManager::class,

        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOfertaCursos::route('/'),
            'create' => Pages\CreateOfertaCurso::route('/create'),
            'edit' => Pages\EditOfertaCurso::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ofertas_curso.ver') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny()
            && (auth()->user()?->can('ofertas_curso.crear') ?? false);
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny()
            && (auth()->user()?->can('ofertas_curso.editar') ?? false);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
