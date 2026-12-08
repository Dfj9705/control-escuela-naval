<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
