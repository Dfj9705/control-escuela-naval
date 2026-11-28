<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoPruebaPafe extends Model
{
    protected $table = 'resultados_prueba_pafe';

    protected $fillable = [
        'intento_pafe_id',
        'prueba_fisica_pafe_id',
        'marca',
    ];

    protected function casts(): array
    {
        return [
            'marca' => 'integer',
            'puntaje' => 'decimal:4',
        ];
    }

    public function intento(): BelongsTo
    {
        return $this->belongsTo(IntentoPafe::class, 'intento_pafe_id');
    }

    public function pruebaFisica(): BelongsTo
    {
        return $this->belongsTo(PruebaFisicaPafe::class, 'prueba_fisica_pafe_id');
    }
}
