<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use App\Http\Traits\UtilitiesTrait;

class SobrepesoController extends Controller
{
    use UtilitiesTrait;

    public function store(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'guia_id'=>'required|integer',
            'total'=>'required|numeric',
            'observaciones'=>'required|string',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $guia = \App\Guia::find($request->input('guia_id'));
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada.'], 500);
        }

        if($guia->estado == 0){
            return response()->json(['error'=>'No es posible asociar un sobrepeso a una guía en estado Pendiente.'], 500);
        }

        $usuario = \App\User::find($guia->usuario_id);
        if(count($usuario)==0){
            return response()->json(['error'=>'Usuario no encontrado.'], 500);
        }

        //Verificar si la guia ya tiene un sobrepeso
        $sobrepeso_previo = \App\Sobrepeso::
            where('guia_id',$request->input('guia_id'))
            ->get();
        if(count($sobrepeso_previo)!=0){
            return response()->json(['error'=>'Esta guía ya tiene un sobrepeso asociado.'], 500);
        }

        $newSobrepeso=\App\Sobrepeso::create([
            'estado' => 0, //pendiente
            'guia_id' => $request->input('guia_id'),
            'usuario_id' => $usuario->id,
            'total' => $request->input('total'),
            'observaciones' =>  $request->input('observaciones'),
        ]);

        //verificar si el usuario tiene sado
        // suficiente para generar el pago inmediato
        if ($usuario->saldo >= $request->input('total')) {
            
            //pasar a pagado
            $newSobrepeso->estado = 1;
            $newSobrepeso->save();

            //descontar saldo al usuario
            $saldo = $usuario->saldo - $request->input('total');
            $usuario->saldo = $saldo;
            $usuario->save();

            //para la facturacion
            $newMovimiento=\App\Movimiento::create([
                
                'tipo' => 3, //pago de sobrepeso
                'facturar' => 0, //no
                'facturado' => 0, //no
                'total' => $request->input('total'),
                'saldo' => $usuario->saldo,
                'usuario_id' => $usuario->id,
                'estado_pago' => 'Aprobado',
                'api_tipo_pago' => 'Saldo',
                'conekta_id' => null,
                'servicio_id' => null,
                'guia_id' => null,
                'sobrepeso_id' => $newSobrepeso->id,

            ]);

        }

        if ($newSobrepeso->estado == 0) {
            $newSobrepeso->estado = 'Pendiente';
        }else if ($newSobrepeso->estado == 1) {
            $newSobrepeso->estado = 'Pagado';
        }

        return response()->json([
            'message'=>'Sobrepeso creado.',
            'sobrepeso'=>$newSobrepeso
        ], 200);      
       
    }

    public function getMisSobrepesos(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $usuarios_ids = [];
        //Cargar el padre y los hijos
        if($usuario->padre_id){
            $hijos = \App\User::where("padre_id", $usuario->padre_id)->get();

            array_push($usuarios_ids, $usuario->padre_id);

            for ($i=0; $i < count($hijos); $i++) { 
                array_push($usuarios_ids, $hijos[$i]->id);
            }
        }else{
            $hijos = \App\User::where("padre_id", $usuario->id)->get();

            array_push($usuarios_ids, $usuario->id);

            for ($i=0; $i < count($hijos); $i++) { 
                array_push($usuarios_ids, $hijos[$i]->id);
            }
        }

        $sobrepesos = \App\Sobrepeso::
            select('id','created_at','estado','guia_id',
                'usuario_id','total','observaciones')
            ->with(['guia' => function ($query) {
                $query->select('id','created_at','proveedor','servicio_tipo_aux','guia','estado','total','remitente_id','destino_id','paquete_id'/*,'usuario_id'*/)
                    ->with(['remitente' => function ($query) {
                        $query->select('id','nombre','apellido','cp');
                    }])
                    ->with(['destino' => function ($query) {
                        $query->select('id','nombre','apellido','cp');
                    }])
                    ->with(['paquete' => function ($query) {
                        $query->select('id','tipo','peso');
                    }]);
            }]) 
            //->where('usuario_id', $usuario->id)
            ->whereIn("usuario_id", $usuarios_ids)
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($sobrepesos); $i++) { 
            if ($sobrepesos[$i]->estado == 0) {
                $sobrepesos[$i]->estado = 'Pendiente';
            }else if ($sobrepesos[$i]->estado == 1) {
                $sobrepesos[$i]->estado = 'Pagado';
            }  

            if ($sobrepesos[$i]->guia->estado == 0) {
                $sobrepesos[$i]->guia->estado = 'Pendiente';
            }else if ($sobrepesos[$i]->guia->estado == 1) {
                $sobrepesos[$i]->guia->estado = 'Creada';
            }else if ($sobrepesos[$i]->guia->estado == 2) {
                $sobrepesos[$i]->guia->estado = 'Cancelación solicitada';
            }else if ($sobrepesos[$i]->guia->estado == 3) {
                $sobrepesos[$i]->guia->estado = 'Cancelada';
            } 

            $rastreo = null;
            if ($sobrepesos[$i]->guia->proveedor == 'Estafeta') {
                $rastreo = 
                    'https://cs.estafeta.com/es/Tracking/searchByGet?wayBill='.$sobrepesos[$i]->guia->guia.'&wayBillType=0&isShipmentDetail=False';
            }else if ($sobrepesos[$i]->guia->proveedor == 'RedPack') {
                $rastreo = 
                    'https://www.redpack.com.mx/es/rastreo/?guias='.$sobrepesos[$i]->guia->guia;
            }else if ($sobrepesos[$i]->guia->proveedor == '99Minutos') {
                $rastreo = 
                    'https://tracking.99minutos.com/search/'.$sobrepesos[$i]->guia->guia;
            }else if ($sobrepesos[$i]->guia->proveedor == 'AmPm') {
                $rastreo = 
                    '';
            }else if ($sobrepesos[$i]->guia->proveedor == 'PaqueteExpress') {
                $rastreo = 
                    '';
            }else if ($sobrepesos[$i]->guia->proveedor == 'FedEx') {
                $rastreo = 
                    'https://www.fedex.com/apps/fedextrack/?action=track&tracknumbers='.$sobrepesos[$i]->guia->guia.'&locale=es_US';
            }else if ($sobrepesos[$i]->guia->proveedor == 'JTExpress') {
                $rastreo = 
                    '';
            }

            $sobrepesos[$i]->guia->rastreo = $rastreo;
        }

        return response()->json([
             'sobrepesos'=>$sobrepesos
        ], 200);
    }

    public function pagar(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'sobrepeso_id'=>'required|integer'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $sobrepeso = \App\Sobrepeso::find($request->input('sobrepeso_id'));
        if(count($sobrepeso)==0){
            return response()->json(['error'=>'Sobrepeso no encontrado'], 500);
        }

        if ($sobrepeso->estado == 1) {
            return response()->json(['error'=>'Este sobrepeso ya está marcado como pagado.'], 500);
        }

        //Pagar con el saldo de la cuenta padre
        if($usuario->padre_id){
            $usuario_padre=\App\User::find($usuario->padre_id);

            //verificar si el usuario tiene sado
            // suficiente para generar el pago 
            if ($usuario_padre->saldo >= $sobrepeso->total) {
                
                //pasar a pagado
                $sobrepeso->estado = 1;
                $sobrepeso->save();

                //descontar saldo al usuario
                $saldo = $usuario_padre->saldo - $sobrepeso->total;
                $usuario_padre->saldo = $saldo;
                $usuario_padre->save();

                //para la facturacion
                $newMovimiento=\App\Movimiento::create([
                    
                    'tipo' => 3, //pago de sobrepeso
                    'facturar' => 0, //no
                    'facturado' => 0, //no
                    'total' => $sobrepeso->total,
                    'saldo' => $usuario_padre->saldo,
                    'usuario_id' => $usuario->id,
                    'estado_pago' => 'Aprobado',
                    'api_tipo_pago' => 'Saldo',
                    'conekta_id' => null,
                    'servicio_id' => null,
                    'guia_id' => null,
                    'sobrepeso_id' => $sobrepeso->id,

                ]);

                return response()->json([
                    'message'=>'Sobrepeso pagado.'
                ], 200);

            }else{
                return response()->json(['error'=>'No dispones del saldo suficiente para pagar el sobrepeso.'], 500);
            }
        }else{
            //verificar si el usuario tiene sado
            // suficiente para generar el pago 
            if ($usuario->saldo >= $sobrepeso->total) {
                
                //pasar a pagado
                $sobrepeso->estado = 1;
                $sobrepeso->save();

                //descontar saldo al usuario
                $saldo = $usuario->saldo - $sobrepeso->total;
                $usuario->saldo = $saldo;
                $usuario->save();

                //para la facturacion
                $newMovimiento=\App\Movimiento::create([
                    
                    'tipo' => 3, //pago de sobrepeso
                    'facturar' => 0, //no
                    'facturado' => 0, //no
                    'total' => $sobrepeso->total,
                    'saldo' => $usuario->saldo,
                    'usuario_id' => $usuario->id,
                    'estado_pago' => 'Aprobado',
                    'api_tipo_pago' => 'Saldo',
                    'conekta_id' => null,
                    'servicio_id' => null,
                    'guia_id' => null,
                    'sobrepeso_id' => $sobrepeso->id,

                ]);

                return response()->json([
                    'message'=>'Sobrepeso pagado.'
                ], 200);

            }else{
                return response()->json(['error'=>'No dispones del saldo suficiente para pagar el sobrepeso.'], 500);
            }
        }

        
              
    }

    public function countSobrepesosPendientes(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $count_sobrepesos = \App\Sobrepeso::
            where('usuario_id', $usuario->id)
            ->where('estado', 0)
            ->count();

        return response()->json([
             'count_sobrepesos'=>$count_sobrepesos
        ], 200);
    }


}
