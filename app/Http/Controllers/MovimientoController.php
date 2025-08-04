<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use App\Http\Traits\UtilitiesTrait;

class MovimientoController extends Controller
{
    use UtilitiesTrait;

    public function getMisMovimientos(Request $request)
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

        $movimientos = \App\Movimiento::
            select('id','created_at','tipo','facturado','facturar','total',
                'usuario_id','estado_pago','api_tipo_pago') 
            //->where('usuario_id', $usuario->id)
            ->whereIn("usuario_id", $usuarios_ids)
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->where('estado_pago', 'Aprobado')
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($movimientos); $i++) { 
            if ($movimientos[$i]->tipo == 1) {
                $movimientos[$i]->tipo = 'Compra';
            }else if ($movimientos[$i]->tipo == 2) {
                $movimientos[$i]->tipo = 'Recarga';
            }else if ($movimientos[$i]->tipo == 3) {
                $movimientos[$i]->tipo = 'Sobrepeso';
            }   
        }

        return response()->json([
             'movimientos'=>$movimientos
        ], 200);
    }

    public function facturar(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'movimiento_id'=>'required|integer'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $movimiento = \App\Movimiento::find($request->input('movimiento_id'));
        if(count($movimiento)==0){
            return response()->json(['error'=>'Movimiento no encontrado'], 500);
        }

        if ($movimiento->estado_pago != 'Aprobado') {
            return response()->json(['error'=>'No es posible facturar un movimiento sin un pago procesado.'], 500);
        }

        if ($movimiento->api_tipo_pago == 'Saldo') {
            return response()->json(['error'=>'No es posible facturar un movimiento con este metodo de pago.'], 500);
        }

        $movimiento->facturar = 1;
        $movimiento->save();

        return response()->json([
            'message'=>'Movimiento en proceso de facturación.'
        ], 200);
       
    }

    //movimientos a facturar
    public function filterFechaMovimientos(Request $request, \App\Movimiento $movimiento)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ( !$request->input('desde'))
        {
            // Se devuelve un array errors con los errores encontrados y cabecera HTTP 422 Unprocessable Entity – [Entidad improcesable] Utilizada para errores de validación.
            return response()->json(['error'=>'Falta completar el campo desde.'],422);
        }

        if ( !$request->input('hasta'))
        {
            // Se devuelve un array errors con los errores encontrados y cabecera HTTP 422 Unprocessable Entity – [Entidad improcesable] Utilizada para errores de validación.
            return response()->json(['error'=>'Falta completar el campo hasta.'],422);
        }

        $movimiento = $movimiento->newQuery();

        if ($request->has('desde') && $request->has('hasta')) {
            if ($request->input('desde') != 'null' && $request->input('desde') != null && $request->input('desde') != '' && $request->input('hasta') != 'null' && $request->input('hasta') != null && $request->input('hasta') != '') {

                $f_desde = explode("/",$request->input('desde'));
                $f_desde_aux = date_create_from_format('Y-m-d' , $f_desde[2].'-'.$f_desde[1].'-'.$f_desde[0]);

                $f_hasta = explode("/",$request->input('hasta'));
                $f_hasta_aux = date_create_from_format('Y-m-d' , $f_hasta[2].'-'.$f_hasta[1].'-'.$f_hasta[0]);

                $movimiento->whereBetween(DB::raw('STR_TO_DATE(created_at,"%Y-%m-%d")'),
                    [
                        date_format($f_desde_aux, "Y-m-d"),
                        date_format($f_hasta_aux, "Y-m-d")
                    ]
                );
            }
        }

        $movimientos = $movimiento->
            select('id','created_at','tipo','facturado','facturar','total',
                'usuario_id','estado_pago','api_tipo_pago') 
            ->where('estado_pago', 'Aprobado')
            ->where('facturar', 1)
            ->with(['usuario' => function ($query) {
                $query->select('id','email','telefono','rfc','business_name','description','zip_code');
            }])
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($movimientos); $i++) { 
            if ($movimientos[$i]->tipo == 1) {
                $movimientos[$i]->tipo = 'Compra';
            }else if ($movimientos[$i]->tipo == 2) {
                $movimientos[$i]->tipo = 'Recarga';
            }else if ($movimientos[$i]->tipo == 3) {
                $movimientos[$i]->tipo = 'Sobrepeso';
            } 

            if ($movimientos[$i]->facturado == 0) {
                $movimientos[$i]->facturado = 'No';
            }else if ($movimientos[$i]->facturado == 1) {
                $movimientos[$i]->facturado = 'Si';
            }  
        }

        return response()->json([
             'movimientos'=>$movimientos
        ], 200);
    }

    public function generarFacturas(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $facturas = json_decode($request->input('facturas'));

        for ($i=0; $i < count($facturas); $i++) { 
            DB::table('movimientos')
                ->where('id', $facturas[$i]->id)
                ->update(['facturado' => 1]);
        }

        return response()->json([
            'message'=>'Facturas generadas.'
        ], 200);      
       
    }

    public function getRecargas(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $movimientos = \App\Movimiento::
            select('id','created_at','tipo','total',
                'usuario_id','estado_pago','api_tipo_pago') 
            ->where('tipo', 2) //recarga
            ->where('estado_pago', 'Aprobado')
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->orderBy('id', 'desc')
            ->get();

        

        return response()->json([
             'movimientos'=>$movimientos
        ], 200);
    }

}
