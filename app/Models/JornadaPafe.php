<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JornadaPafe extends Model
{
    protected $table = 'jornadas_pafe';

    protected $fillable = [
        'periodo_academico_id',
        'fecha_programada',
    ];

    protected function casts(): array
    {
        return [
            'fecha_programada' => 'date',
        ];
    }

    public function periodoAcademico(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'periodo_academico_id');
    }

    public function participaciones(): HasMany
    {
        return $this->hasMany(ParticipacionPafe::class, 'jornada_pafe_id');
    }
}
