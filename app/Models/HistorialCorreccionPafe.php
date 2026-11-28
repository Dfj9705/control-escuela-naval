<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialCorreccionPafe extends Model
{
    protected $table = 'historial_correcciones_pafe';

    public $timestamps = false;

    protected $fillable = [
        'intento_pafe_id',
        'revocado_por_id',
        'revocado_en',
        'motivo',
        'resultado_anterior',
    ];

    protected function casts(): array
    {
        return [
            'revocado_en' => 'datetime',
            'resultado_anterior' => 'array',
        ];
    }

    public function intento(): BelongsTo
    {
        return $this->belongsTo(IntentoPafe::class, 'intento_pafe_id');
    }

    public function revocadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revocado_por_id');
    }
}
