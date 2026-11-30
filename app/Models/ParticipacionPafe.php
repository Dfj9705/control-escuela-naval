<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ParticipacionPafe extends Model
{
    protected $table = 'participaciones_pafe';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_EVALUADA = 'evaluada';

    public const MOTIVO_AUSENCIA = 'ausencia';
    public const MOTIVO_REBAJO_MEDICO = 'rebajo_medico';

    protected $fillable = [
        'jornada_pafe_id',
        'cadete_id',
        'estado',
        'motivo_pendiente',
    ];

    public function jornadaPafe(): BelongsTo
    {
        return $this->belongsTo(JornadaPafe::class, 'jornada_pafe_id');
    }

    public function cadete(): BelongsTo
    {
        return $this->belongsTo(Cadete::class, 'cadete_id');
    }

    public function intentos(): HasMany
    {
        return $this->hasMany(IntentoPafe::class, 'participacion_pafe_id');
    }

    public function intentoConfirmado(): HasOne
    {
        return $this->hasOne(IntentoPafe::class, 'participacion_pafe_id')
            ->where('intentos_pafe.estado', IntentoPafe::ESTADO_CONFIRMADO);
    }
}
