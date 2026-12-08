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
