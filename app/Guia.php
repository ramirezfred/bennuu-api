<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Guia extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'guias';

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
        'guia','estado',
        'api','api_proveedor','proveedor',
        'servicio_tipo','servicio_tipo_aux','precio',
        'comision','total','detalle',
        'api_1','api_2','api_3','api_4','api_5','api_6','api_7','api_8',
        'usuario_id',
        'remitente_id','destino_id','paquete_id',
        'pdf','purchase_id_me','purchase_status_me',
        'estado_pago','api_tipo_pago','conekta_id',
        'bandera_reembolso','adjuntada','shipping_id',
        'tipo','paquete_prepagado_id'
    ];


    //estado 0=pendiente 1=creada 2=cancelación solicitada 3=cancelada 4=eliminada

    //solo se pueden eliminar las guias en estado 0=pendiente

    //tipo 1=guia normal 2=guia prepagada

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

    public function remitente()
    {
        return $this->belongsTo('App\Remitente', 'remitente_id');
    }

    public function destino()
    {
        return $this->belongsTo('App\Destino', 'destino_id');
    }

    public function paquete()
    {
        return $this->belongsTo('App\Paquete', 'paquete_id');
    }

    public function sobrepeso()
    {
        return $this->hasOne('App\Sobrepeso', 'guia_id');
    }
}
