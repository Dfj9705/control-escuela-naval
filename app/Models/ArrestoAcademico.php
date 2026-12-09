<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArrestoAcademico extends Model
{
    public const TIPO_PARCIAL = 'parcial';
    public const TIPO_FINAL_CURSO = 'final_curso';

    protected $table = 'arrestos_academicos';

    protected $fillable = [
        'inscripcion_curso_id',
        'tipo_resultado',
        'numero_resultado',
        'nota_sobre_100',
        'dias_arresto',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'numero_resultado' => 'integer',
            'nota_sobre_100' => 'decimal:2',
            'dias_arresto' => 'integer',
        ];
    }

    public function inscripcionCurso(): BelongsTo
    {
        return $this->belongsTo(InscripcionCurso::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
