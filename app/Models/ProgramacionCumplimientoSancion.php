<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionCumplimientoSancion extends Model
{
    protected $table = 'programaciones_cumplimiento_sancion';

    protected $fillable = [
        'sancion_disciplinaria_id',
        'fecha_programada',
        'horas_programadas',
        'programado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_programada' => 'date',
            'horas_programadas' => 'integer',
        ];
    }

    public function sancionDisciplinaria(): BelongsTo
    {
        return $this->belongsTo(SancionDisciplinaria::class);
    }

    public function programadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'programado_por');
    }
}
