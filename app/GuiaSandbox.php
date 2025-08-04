<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class GuiaSandbox extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'guias_sandbox';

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
        'api_1','api_2','api_3',
        'usuario_id',
        'remitente_id','destino_id','paquete_id',
        'pdf','purchase_id_me','purchase_status_me',
        'estado_pago','api_tipo_pago','conekta_id',
        'bandera_reembolso','adjuntada'
    ];


    //estado 0=pendiente 1=creada 2=cancelación solicitada 3=cancelada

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
