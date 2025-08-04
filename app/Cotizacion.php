<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Cotizacion extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cotizaciones';

    // Eloquent asume que cada tabla tiene una clave primaria con una columna llamada id.
    // Si éste no fuera el caso entonces hay que indicar cuál es nuestra clave primaria en la tabla:
    //protected $primaryKey = 'id';

    //public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['usuario_id','estado'];

    //Flujo de peticiones
    //estado
    // 1 Origen creado
    // 2 Destino creado
    // 3 Paquete creado
    // 4 Servicio seleccionado para la compra
    // 5 Guia creada
    // 6 Saldo recargado al usuario por error durante el Post de guia 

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

    public function servicios()
    {
        return $this->hasMany('App\Servicio', 'cotizacion_id');
    }
}
