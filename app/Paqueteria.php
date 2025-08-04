<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Paqueteria extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'paqueterias';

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
        'usuario_id',
        'api',
        'tipo',
        'Estafeta',
        'RedPack',
        '_99Minutos',
        'AmPm',
        'PaqueteExpress',
        'FedEx',
        'JTExpress',
        'DHL',
        'TresGuerras',
    ];

    //tipo 1=sobre/caja 2=pallet

    //api = 1 
    //api = 2 
    //api = 3 
    //api = 4 
    //api = 5 Teiker
    //api = 6 EnviaTodo (Se quito del algoritmo)
    //api = 7 CargoMart
    //api = 8 Manuable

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
}
