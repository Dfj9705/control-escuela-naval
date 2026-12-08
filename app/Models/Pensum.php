<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pensum extends Model
{
    protected $table = 'pensums';

    protected $fillable = [
        'nombre',
        'version',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function pensumCursos(): HasMany
    {
        return $this->hasMany(PensumCurso::class);
    }
}
