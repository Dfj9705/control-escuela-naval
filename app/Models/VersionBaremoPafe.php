<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VersionBaremoPafe extends Model
{
    protected $table = 'versiones_baremo_pafe';

    protected $fillable = [
        'nombre',
        'documento_fuente',
        'vigente_desde',
    ];

    protected function casts(): array
    {
        return [
            'vigente_desde' => 'date',
        ];
    }

    public function intentos(): HasMany
    {
        return $this->hasMany(IntentoPafe::class, 'version_baremo_pafe_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(EscalaPuntuacionPafe::class, 'version_baremo_pafe_id');
    }
}
