<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaquetePrepagado extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'paquetes_prepagados';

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
        'alias',
        'tipo',
        'alto',
        'ancho',
        'largo',
        'peso',
        'peso_masa',
        'peso_vol',
        'descripcion',
        'cantidad',
        'valor_mercancia',
        'claveProdServ',
        'descripcion_producto',
        'clave_unidad',
        'nombre_unidad',
        'api',
        'api_proveedor',
        'proveedor',
        'servicio_tipo',
        'servicio_tipo_aux',
        'precio',
        'cpR',
        'cpD',
        'usuario_id',
        'count_asignadas',
        'count_generadas',
        'flag_eliminado'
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
}
