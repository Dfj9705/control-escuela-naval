<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaCurso extends Model
{
    protected $table = 'ofertas_curso';

    protected $fillable = [
        'pensum_curso_id',
        'periodo_academico_id',
        'grupo',
        'instructor_user_id',
        'esquema_evaluacion'
    ];

    protected function casts(): array
    {
        return [
            'consolidado_aprobado_at' => 'datetime',
            'consolidado_aprobado' => 'array',
        ];
    }

    public const ESQUEMAS_EVALUACION = [
        'ordinario_dos_parciales' => 'Ordinario con dos parciales',
        'ingles_americano' => 'Inglés Americano',
        'fisico_deportivo' => 'Físico-deportivo',
        'octavo_pendiente' => 'Octavo semestre · ponderación pendiente',
    ];
    public function pensumCurso(): BelongsTo
    {
        return $this->belongsTo(PensumCurso::class);
    }

    public function periodoAcademico(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionCurso::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_user_id');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(EvaluacionCurso::class);
    }
}
