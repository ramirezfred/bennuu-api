<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaqueteriaServicio extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'paqueteria_servicios';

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
        'nombre_transportista', // Ej: DHL, FedEx
        'tipo_servicio',        // Ej: estandar, express
        'nombre_mostrar',       // Ej: DHL Día siguiente
    ];

    //Api_1 = 
    //Api_2 = 
    //Api_3 = 
    //Api_4 = Pak2Go
    //Api_5 = Teiker
    //Api_6 = EnviaTodo
    //Api_7 = CargoMart
    //Api_8 = Manuable



    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [];
}
