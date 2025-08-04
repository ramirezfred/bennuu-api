<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;
use Validator;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\SmsTrait;
use App\Http\Traits\BlackListTrait;

class PayPalController extends Controller
{
    use UtilitiesTrait;
    use SmsTrait;
    use BlackListTrait;

    public function recargarSaldo(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'saldo'=>'required|numeric',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }        

        $usuario = \App\User::find($usuario->id);
        if(count($usuario)==0){
            return response()->json(['error'=>'Usuario no encontrado'], 500);
        }

        //Agregar el saldo al usuario
        $newSaldo = $usuario->saldo + $request->input('saldo');
        $usuario->saldo = $newSaldo;
        $usuario->save();

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 2, //recarga
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $request->input('saldo'),
            'saldo' => $usuario->saldo,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Aprobado',
            'api_tipo_pago' => 'PayPal',
            'conekta_id' => null,
            'servicio_id' => null,
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]); 

        /*Verificar si el usuario tiene sobrepesos
         para pagarlos automaticamente*/
        $this->verificarSobrepesos($usuario->id);

        $usuario = \App\User::find($usuario->id);

        return response()->json([
            'message'=>'Saldo agregado.',
            'saldo'=>$usuario->saldo
        ], 200);
    }

    public function verificarSobrepesos($usuario_id)
    {
        $sobrepesos = \App\Sobrepeso::
            where('estado',0) //pendiente por pagar
            ->where('usuario_id',$usuario_id)
            ->get();

        if(count($sobrepesos)==0){
            return 0;
        }

        $usuario = \App\User::find($usuario_id);

        for ($i=0; $i < count($sobrepesos); $i++) { 

            //verificar si el usuario tiene sado
            // suficiente para generar el pago inmediato
            if ($usuario->saldo >= $sobrepesos[$i]->total) {
                
                //pasar a pagado
                $sobrepesos[$i]->estado = 1;
                $sobrepesos[$i]->save();

                //descontar saldo al usuario
                $saldo = $usuario->saldo - $sobrepesos[$i]->total;
                $usuario->saldo = $saldo;
                $usuario->save();

                //para la facturacion
                $newMovimiento=\App\Movimiento::create([
                    
                    'tipo' => 3, //pago de sobrepeso
                    'facturar' => 0, //no
                    'facturado' => 0, //no
                    'total' => $sobrepesos[$i]->total,
                    'saldo' => $usuario->saldo,
                    'usuario_id' => $usuario->id,
                    'estado_pago' => 'Aprobado',
                    'api_tipo_pago' => 'Saldo',
                    'conekta_id' => null,
                    'servicio_id' => null,
                    'guia_id' => null,
                    'sobrepeso_id' => $sobrepesos[$i]->id,

                ]);

            }
        }

        

        return 0;      
       
    }

}
