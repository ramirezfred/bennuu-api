<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'movimientos';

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
        'tipo','facturar','facturado',
        'total','saldo','usuario_id','estado_pago',
        'api_tipo_pago','conekta_id',
        'servicio_id','guia_id','sobrepeso_id'
    ];

    //tipo 1=compra guia 2=recarga 3=pago sobrepeso
    //facturar 0=no 1=si para cuando el cliente decide facturar
    //facturado 0=no 1=si para cuando se envia el movimiento al contador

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
