<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Aviso extends Model
{
    protected $table = 'avisos';
    
    protected $fillable = [
        'fecha_desde',
        'fecha_hasta',
        'titulo',
        'mensaje',
        'icono',
        'activo',
        'imagen'
    ];

    protected $dates = [
        'fecha_desde',
        'fecha_hasta',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    /**
     * Scope para obtener avisos vigentes
     */
    public function scopeVigentes($query)
    {
        $hoy = Carbon::now()->toDateString();
        return $query->where('activo', true)
                    ->where('fecha_desde', '<=', $hoy)
                    ->where('fecha_hasta', '>=', $hoy);
    }
}
