<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use Validator;
use DB;
use DateTime;

use Exception;

use App\Http\Traits\UtilitiesTrait;

date_default_timezone_set('America/Mexico_City');

class PaquetesPrepagadosController extends Controller
{
    use UtilitiesTrait;

    public function index(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $objs = \App\PaquetePrepagado::
            whereNull('flag_eliminado')
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
             'coleccion'=>$objs
        ], 200);
    }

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
            'alias'=>'required|string|max:255',
            'tipo'=>'required|string|min:4|max:6',
            'alto'=>'required|integer',
            'ancho'=>'required|integer',
            'largo'=>'required|integer',
            'peso'=>'required|integer',
            'peso_masa'=>'required|integer',
            'peso_vol'=>'required|integer',
            'descripcion'=>'required|string|min:3|max:25',
            'cantidad'=>'required|integer',
            'valor_mercancia'=>'required|numeric',
            'claveProdServ'=>'required|string|min:3|max:8',
            'descripcion_producto'=>'required|string|min:3|max:100',
            'clave_unidad'=>'required|string|min:3|max:3',
            'nombre_unidad'=>'required|string|min:3|max:110',
            'api'=>'required|integer',
            'api_proveedor'=>'required|string',
            'proveedor'=>'required|string',
            'servicio_tipo'=>'required|string',
            'servicio_tipo_aux'=>'required|string',
            'precio'=>'required|numeric',
            'cpR'=>'required|string',
            'cpD'=>'required|string',
            'usuario_id'=>'required|numeric',
            'count_asignadas'=>'required|numeric',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        if($request->input('tipo')!='Sobre' && $request->input('tipo')!='Caja' && $request->input('tipo')!='Tarima'){
            return response()->json(['error'=>'tipo debe ser Sobre, Caja o Tarima'], 500);
        }

        if($request->input('tipo')=='Sobre' || $request->input('tipo')=='Caja'){

            if($request->input('alto')<1 || $request->input('alto')>100){
                return response()->json(['error'=>'alto debe estar entre 1 a 100'], 500);
            }
            if($request->input('ancho')<1 || $request->input('ancho')>100){
                return response()->json(['error'=>'ancho debe estar entre 1 a 100'], 500);
            }
            if($request->input('largo')<1 || $request->input('largo')>100){
                return response()->json(['error'=>'largo debe estar entre 1 a 100'], 500);
            }
            if($request->input('peso')<1 || $request->input('peso')>70){
                return response()->json(['error'=>'peso debe estar entre 1 a 70'], 500);
            }

        }else if($request->input('tipo')=='Tarima'){
            if($request->input('alto')<110 || $request->input('alto')>1000){
                return response()->json(['error'=>'alto debe estar entre 110 a 1000'], 500);
            }
            if($request->input('ancho')<110 || $request->input('ancho')>1000){
                return response()->json(['error'=>'ancho debe estar entre 110 a 1000'], 500);
            }
            if($request->input('largo')<110 || $request->input('largo')>1000){
                return response()->json(['error'=>'largo debe estar entre 110 a 1000'], 500);
            }
            if($request->input('peso')<70 || $request->input('peso')>1000){
                return response()->json(['error'=>'peso debe estar entre 70 a 1000'], 500);
            }
        }


        if($request->input('valor_mercancia')<100 || $request->input('valor_mercancia')>10000){
            return response()->json(['error'=>'valor_mercancia debe estar entre 100 a 10000'], 500);
        }

        $usuario=\App\User::
            whereNull('flag_eliminado')
            ->find($request->input('usuario_id'));

        if (!$usuario)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'No existe el usuario al que se quiere asociar el paquete.'], 404);
        } 
        

        if($newObj=\App\PaquetePrepagado::create([
            'alias'=>$request->input('alias'),
            'tipo'=>$request->input('tipo'),
            'alto'=>$request->input('alto'),
            'ancho'=>$request->input('ancho'),
            'largo'=>$request->input('largo'),
            'peso'=>$request->input('peso'),
            'peso_masa'=>$request->input('peso_masa'),
            'peso_vol'=>$request->input('peso_vol'),
            'descripcion'=>$request->input('descripcion'),
            'cantidad'=>$request->input('cantidad'),
            'valor_mercancia'=>$request->input('valor_mercancia'),
            'claveProdServ'=>$request->input('claveProdServ'),
            'descripcion_producto'=>$request->input('descripcion_producto'),
            'clave_unidad'=>$request->input('clave_unidad'),
            'nombre_unidad'=>$request->input('nombre_unidad'),
            'api'=>$request->input('api'),
            'api_proveedor'=>$request->input('api_proveedor'),
            'proveedor'=>$request->input('proveedor'),
            'servicio_tipo'=>$request->input('servicio_tipo'),
            'servicio_tipo_aux'=>$request->input('servicio_tipo_aux'),
            'precio'=>$request->input('precio'),
            'cpR'=>$request->input('cpR'),
            'cpD'=>$request->input('cpD'),
            'usuario_id'=>$request->input('usuario_id'),
            'count_asignadas'=>$request->input('count_asignadas'),
            'count_generadas'=>0,
        ])){

           return response()->json(['message'=>'Paquete creado.',
             'paquete'=>$newObj], 200);
        }else{
            return response()->json(['error'=>'Error al crear el paquete.'], 500);
        }
  
    }

    public function destroy(Request $request, $id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }
        
        $obj=\App\PaquetePrepagado::find($id);

        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Paquete no encontrado.'], 404);
        } 

        $obj->flag_eliminado = 1;
        $obj->save();

        return response()->json(['message'=>'Se ha eliminado correctamente el paquete.'], 200);
    }

    public function misPaquetes(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $padre_id = null;
        //Cargar el id del padre
        if($usuario->padre_id){
            $padre_id = $usuario->padre_id;
        }else{
            $padre_id = $usuario->id;
        }

        $objs = \App\PaquetePrepagado::
            whereNull('flag_eliminado')
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            //->where('count_generadas','<','count_asignadas')
            ->where('usuario_id',$padre_id)
            ->orderBy('id', 'desc')
            ->get();

        $objs_aux = [];

        for ($i=0; $i < count($objs); $i++) { 
            if($objs[$i]->count_generadas < $objs[$i]->count_asignadas){
                $objs[$i]->count_disponibles = $objs[$i]->count_asignadas - $objs[$i]->count_generadas;
                array_push($objs_aux,$objs[$i]);
            }  
        }

        return response()->json([
            'coleccion'=>$objs_aux
        ], 200);
    }

    
}
