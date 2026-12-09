<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InscripcionCurso extends Model
{
    protected $table = 'inscripciones_curso';

    protected $fillable = [
        'oferta_curso_id',
        'asignacion_semestre_id',
    ];

    public function ofertaCurso(): BelongsTo
    {
        return $this->belongsTo(OfertaCurso::class);
    }

    public function asignacionSemestre(): BelongsTo
    {
        return $this->belongsTo(AsignacionSemestre::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(CalificacionCurso::class);
    }

    public function arrestosAcademicos(): HasMany
    {
        return $this->hasMany(ArrestoAcademico::class);
    }

}
