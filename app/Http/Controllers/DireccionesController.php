<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\UtilitiesTrait;

class DireccionesController extends Controller
{
    use UtilitiesTrait;

    public function misRemitentes(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Cargar las direcciones de la cuenta padre
        if($usuario->padre_id){
            $direcciones = \App\UserRemitente::where("usuario_id", $usuario->padre_id)->get();
        }else{
            $direcciones = \App\UserRemitente::where("usuario_id", $usuario->id)->get();
        }

        return response()->json([
            'direcciones'=>$direcciones
        ], 200);
    }

    public function misDestinos(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $direcciones = \App\UserDestino::where("usuario_id", $usuario->id)->get();

        return response()->json([
            'direcciones'=>$direcciones
        ], 200);
    }
}
