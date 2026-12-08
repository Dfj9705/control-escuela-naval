<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PensumCurso extends Model
{
    protected $table = 'pensum_cursos';

    protected $fillable = [
        'pensum_id',
        'semestre_id',
        'curso_id',
    ];

    public function pensum(): BelongsTo
    {
        return $this->belongsTo(Pensum::class);
    }

    public function semestre(): BelongsTo
    {
        return $this->belongsTo(Semestre::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaCurso::class);
    }
}
