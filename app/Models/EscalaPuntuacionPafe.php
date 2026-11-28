<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscalaPuntuacionPafe extends Model
{
    protected $table = 'escalas_puntuacion_pafe';

    protected $fillable = [
        'version_baremo_pafe_id',
        'prueba_fisica_pafe_id',
        'categoria',
        'edad',
        'marca',
        'puntaje',
    ];

    protected function casts(): array
    {
        return [
            'edad' => 'integer',
            'marca' => 'integer',
            'puntaje' => 'integer',
        ];
    }

    public function versionBaremo(): BelongsTo
    {
        return $this->belongsTo(VersionBaremoPafe::class, 'version_baremo_pafe_id');
    }

    public function pruebaFisica(): BelongsTo
    {
        return $this->belongsTo(PruebaFisicaPafe::class, 'prueba_fisica_pafe_id');
    }
}
