<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntentoPafe extends Model
{
    public const ESTADO_INCOMPLETO = 'incompleto';
    public const ESTADO_PENDIENTE_CONFIRMACION = 'pendiente_confirmacion';
    public const ESTADO_CONFIRMADO = 'confirmado';
    public const ESTADO_CONFIRMACION_SIN_EFECTO = 'confirmacion_sin_efecto';

    protected $table = 'intentos_pafe';

    protected $fillable = [
        'participacion_pafe_id',
        'oficial_examinador_id',
        'version_baremo_pafe_id',
        'fecha_efectiva',
        'edad_cumplida',
        'categoria_aplicada',
        'observaciones',
        'peso_libras',
        'estatura_metros',
        'perfil_biofisico',
        'imc',
        'nota_final'
    ];

    protected function casts(): array
    {
        return [
            'fecha_efectiva' => 'date',
            'edad_cumplida' => 'integer',
            'peso_libras' => 'decimal:2',
            'estatura_metros' => 'decimal:3',
            'imc' => 'decimal:2',
            'nota_final' => 'decimal:4',
            'confirmado_en' => 'datetime',
        ];
    }

    public function participacion(): BelongsTo
    {
        return $this->belongsTo(ParticipacionPafe::class, 'participacion_pafe_id');
    }

    public function versionBaremo(): BelongsTo
    {
        return $this->belongsTo(VersionBaremoPafe::class, 'version_baremo_pafe_id');
    }

    public function examinador(): BelongsTo
    {
        return $this->belongsTo(Oficial::class, 'oficial_examinador_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_id');
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por_id');
    }

    public function resultados(): HasMany
    {
        return $this->hasMany(ResultadoPruebaPafe::class, 'intento_pafe_id');
    }

    public function historialCorrecciones(): HasMany
    {
        return $this->hasMany(HistorialCorreccionPafe::class, 'intento_pafe_id');
    }
}
