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
            ]);
    }
}
