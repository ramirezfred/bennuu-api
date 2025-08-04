<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\UtilitiesTrait;

class PaquetesController extends Controller
{
    use UtilitiesTrait;

    public function misPaquetes(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Cargar los paquetes de la cuenta padre
        if($usuario->padre_id){
            $paquetes = \App\UserPaquete::where("usuario_id", $usuario->padre_id)->get();
        }else{
            $paquetes = \App\UserPaquete::where("usuario_id", $usuario->id)->get();
        }

        return response()->json([
            'paquetes'=>$paquetes
        ], 200);
    }
}
