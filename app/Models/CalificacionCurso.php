<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionCurso extends Model
{
    protected $table = 'calificaciones_curso';

    protected $fillable = [
        'oferta_curso_id',
        'evaluacion_curso_id',
        'inscripcion_curso_id',
        'punteo_obtenido',
    ];

    protected function casts(): array
    {
        return [
            'punteo_obtenido' => 'decimal:2',
        ];
    }

    public function evaluacionCurso(): BelongsTo
    {
        return $this->belongsTo(EvaluacionCurso::class);
    }

    public function inscripcionCurso(): BelongsTo
    {
        return $this->belongsTo(InscripcionCurso::class);
    }
}
