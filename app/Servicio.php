<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'servicios';

    // Eloquent asume que cada tabla tiene una clave primaria con una columna llamada id.
    // Si éste no fuera el caso entonces hay que indicar cuál es nuestra clave primaria en la tabla:
    //protected $primaryKey = 'id';

    //public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'api',
        'api_proveedor',
        'proveedor',
        'servicio_tipo',
        'servicio_tipo_aux',
        'precio',
        'comision',
        'total',
        'detalle',
        'api_1',
        'api_2',
        'api_3',
        'api_4',
        'api_5',
        'api_6',
        'api_7',
        'api_8',
        'cotizacion_id',
        'usuario_id',
        'bandera_compra',
        'estado_pago',
        'api_tipo_pago',
        'conekta_id'
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [];

    public function usuario()
    {
        return $this->belongsTo('App\User', 'usuario_id');
    }

    public function cotizacion()
    {
        return $this->belongsTo('App\Cotizacion', 'cotizacion_id');
    }
}
