<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Remitente extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'remitentes';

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
        'cp',
        'alias',
        'calle',
        'colonia',
        'referencia',
        'num_interior',
        'num_exterior',
        'ciudad',
        'estado',
        'estado_code',
        'empresa',
        'nombre',
        'apellido',
        'email',
        'telefono',
        'rfc',
        'cotizacion_id',
        'usuario_id',
        'address_from_me',
        'address_to_me'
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
