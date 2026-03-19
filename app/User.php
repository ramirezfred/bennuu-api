<?php

namespace App;

use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;

use App\Traits\UtilitiesClass;

class User extends Model implements AuthenticatableContract,
                                    AuthorizableContract,
                                    CanResetPasswordContract
{
    use Authenticatable, Authorizable, CanResetPassword;
        /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'usuarios';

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
        'email','password','nombre','telefono',
        'imagen', 'tipo_usuario','codigo_verificacion','validado',
        'status','saldo','codigo_ususario','count_sms',
        'curp','eliminado',

        //datos para la facturacion
        'rfc','business_name','regimen','zip_code',
        'provided_id','description','physical','moral',
        'provided_id_regimen','description_regimen','business_email',

        'pass_config',

        'comision',
        'tipo_comision',
        'comision2',
        'tipo_comision2',
        'padre_id',
        'flag_eliminado',
    ];

        //tipo_usuario 1=admin 2=cliente
        //validado 0=no validado 1=validado
        //status 0=OFF 1=ON 
        //eliminado 0=no 1=si

        //comision sobres/cajas
        //comision2 pallets

        //tipo_comision fijo, porcentaje, adicional
        //tipo_comision2 fijo, porcentaje, adicional

        //pass_config pass para operaciones del admin

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = ['password'];

}
