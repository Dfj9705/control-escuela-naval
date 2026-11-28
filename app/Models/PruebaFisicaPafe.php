<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PruebaFisicaPafe extends Model
{
    protected $table = 'pruebas_fisicas_pafe';

    protected $fillable = [
        'codigo',
        'nombre',
        'unidad',
    ];

    public function resultados(): HasMany
    {
        return $this->hasMany(ResultadoPruebaPafe::class, 'intento_pafe_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(EscalaPuntuacionPafe::class, 'prueba_fisica_pafe_id');
    }
}
