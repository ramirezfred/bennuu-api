<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BlackList extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'blacklist';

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
        'usuario_id','ip',
    ];

    //status 0=rechazada 1=aprobada

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [];
}
