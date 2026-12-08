<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluacionCurso extends Model
{
    public const TIPO_DIAGNOSTICO = 'diagnostico';
    public const TIPO_PARCIAL = 'parcial';
    public const TIPO_ZONA = 'zona';
    public const TIPO_FINAL = 'final';

    protected $table = 'evaluaciones_curso';

    protected $fillable = [
        'oferta_curso_id',
        'nombre',
        'tipo',
        'numero',
        'punteo_maximo',
        'aporte_puntos',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'punteo_maximo' => 'decimal:2',
            'aporte_puntos' => 'decimal:2',
        ];
    }

    public function ofertaCurso(): BelongsTo
    {
        return $this->belongsTo(OfertaCurso::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(CalificacionCurso::class);
    }
}
