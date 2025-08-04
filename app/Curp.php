<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Curp extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'curps';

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
        'usuario_id','curp','nombre',
        'apellido1','apellido2','dia',
        'mes','anio','sexo',
        'estado'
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
