<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CumplimientoSancion extends Model
{
    protected $table = 'cumplimientos_sancion';

    protected $fillable = [
        'sancion_disciplinaria_id',
        'fecha_cumplimiento',
        'horas_cumplidas',
        'registrado_por',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cumplimiento' => 'date',
            'horas_cumplidas' => 'integer',
        ];
    }

    public function sancionDisciplinaria(): BelongsTo
    {
        return $this->belongsTo(SancionDisciplinaria::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
