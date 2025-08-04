<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;

use App\Http\Traits\UtilitiesTrait;

class SistemaController extends Controller
{

    use UtilitiesTrait;

    public function getBalance(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $balance = \App\Sistema::all();

        return response()->json([
            'balance'=>$balance
        ], 200);
    }

    public function recargarSaldoAPI(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'api_id'=>'required|integer',
            'saldo'=>'required|numeric',
            'pass_config'=>'required|string'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        if($admin->pass_config != md5($request->input('pass_config'))){
            return response()->json(['error' => 'Password inválido.'], 401);
        }

        $api = \App\Sistema::find($request->input('api_id'));
        if(count($api)==0){
            return response()->json(['error'=>'Api no encontrada'], 500);
        }

        //Agregar el saldo al la API
        $newSaldo = $api->saldo + $request->input('saldo');
        $api->saldo = $newSaldo;
        $api->save();

        //registrar la recarga de saldo
        $newObj=\App\Saldo::create([
            'api_id'=>$request->input('api_id'),
            'saldo'=>$request->input('saldo'),
        ]);

        return response()->json([
            'message'=>'Saldo agregado.',
            'saldo'=>$api->saldo
        ], 200);
    }

    public function descontarSaldoAPI(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'api_id'=>'required|integer',
            'saldo'=>'required|numeric',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $api = \App\Sistema::find($request->input('api_id'));
        if(count($api)==0){
            return response()->json(['error'=>'Api no encontrada'], 500);
        }

        //Descontar el saldo al la API
        $newSaldo = $api->saldo - $request->input('saldo');
        $api->saldo = $newSaldo;
        $api->save();

        return response()->json([
            'message'=>'Saldo descontado.',
            'saldo'=>$api->saldo
        ], 200);
    }

    public function reintegrarSaldoAPI(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'api_id'=>'required|integer',
            'saldo'=>'required|numeric',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $api = \App\Sistema::find($request->input('api_id'));
        if(count($api)==0){
            return response()->json(['error'=>'Api no encontrada'], 500);
        }

        //Reintegrar el saldo al la API
        $newSaldo = $api->saldo + $request->input('saldo');
        $api->saldo = $newSaldo;
        $api->save();

        return response()->json([
            'message'=>'Saldo reintegrado.',
            'saldo'=>$api->saldo
        ], 200);
    }

    
}
