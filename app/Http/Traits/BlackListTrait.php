<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;

use Carbon\Carbon;


trait BlackListTrait
{
    
	public static function _banear($usuario_id, $ip)
    {
        $nuevoObj=\App\BlackList::create([
            'usuario_id' => $usuario_id,
            'ip' => $ip,

        ]);

        return 1;
        
    }

    public static function _desbanear($usuario_id)
    {
        DB::table('blacklist')
            ->where('usuario_id', $usuario_id)
            ->delete();

        return 1;
        
    }

    public static function _validarIp($ip)
    {
        /*bandera para controlar si la ip tiene ban*/
        $status = true;

        if ($ip != null && $ip!='') {

            /*verificar si esta en la lista negra*/
            $count = \App\BlackList::
                where('ip',$ip)
                ->count();
            
            if ($count > 0) {
                $status = false;
            }
               
        }

        return $status;

    }

}
