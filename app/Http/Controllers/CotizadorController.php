<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use Exception;

use Mail;
use Session;
use Redirect;
use Swift_SmtpTransport;
use Swift_Mailer;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\ApiEnvioExpressTrait;
use App\Http\Traits\ApiEnviosPerrosTrait;
use App\Http\Traits\ApiMiEnvioTrait;
use App\Http\Traits\ApiEmissaryTrait;
use App\Http\Traits\ConfigGuiasTrait;

use App\Http\Traits\ApiTeikerTrait;
use App\Http\Traits\ApiEnviaTodoTrait;
use App\Http\Traits\ApiCargoMartTrait;
use App\Http\Traits\ApiManuableTrait;
use App\Http\Traits\ApiPak2GoTrait;

date_default_timezone_set('America/Mexico_City');

class CotizadorController extends Controller
{
    use UtilitiesTrait;
    use ApiEnvioExpressTrait;
    use ApiEnviosPerrosTrait;
    use ApiMiEnvioTrait;
    use ApiEmissaryTrait;
    use ConfigGuiasTrait;

    use ApiTeikerTrait;
    use ApiEnviaTodoTrait;
    use ApiCargoMartTrait;
    use ApiManuableTrait;
    use ApiPak2GoTrait;

    public function iniciarCotizacion(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if($newObj=\App\Cotizacion::create([
            'usuario_id' => $usuario->id,
            'estado' => null,
        ])){
           return response()->json(['message'=>'Cotización iniciada.',
             'cotizacion_id'=>$newObj->id], 200);
        }else{
            return response()->json(['error'=>'Error al iniciar la cotización.'], 500);
        }
    }

    public function storeRemitente(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'cp'=>'required|string|min:5|max:5',
            'alias'=>'required|string|max:255',
            'calle'=>'required|string|min:2|max:24',
            'colonia'=>'required|string|min:2|max:30',
            'referencia'=>'required|string|max:25',
            'num_interior'=>'string|min:2|max:5',
            'num_exterior'=>'required|string|min:2|max:5',
            'ciudad'=>'required|string|min:2|max:30',
            'estado'=>'required|string|min:2|max:30',
            'estado_code'=>'required|string|min:2|max:30',
            'empresa'=>'string|min:2|max:28',
            'nombre'=>'required|string|min:2|max:14',
            'apellido'=>'required|string|min:2|max:14',
            'email'=>'required|email|string|max:255',
            'telefono'=>'required|numeric|digits:10',
            'rfc'=>'required|string|min:13|max:13',
            'cotizacion_id'=>'required|integer',
            'guardar'=>'required|boolean',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $cotizacion = \App\Cotizacion::find($request->input('cotizacion_id'));
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $padre_id = null;
        //Cargar el id del padre
        if($usuario->padre_id){
            $padre_id = $usuario->padre_id;
        }else{
            $padre_id = $usuario->id;
        }

        if($newObj=\App\Remitente::create([
            'cp'=>$request->input('cp'),
            'alias'=>$request->input('alias'),
            'calle'=>$request->input('calle'),
            'colonia'=>$request->input('colonia'),
            'referencia'=>$request->input('referencia'),
            'num_interior'=>$request->input('num_interior'),
            'num_exterior'=>$request->input('num_exterior'),
            'ciudad'=>$request->input('ciudad'),
            'estado'=>$request->input('estado'),
            'estado_code'=>$request->input('estado_code'),
            'empresa'=>$request->input('empresa'),
            'nombre'=>$request->input('nombre'),
            'apellido'=>$request->input('apellido'),
            'email'=>$request->input('email'),
            'telefono'=>$request->input('telefono'),
            'rfc'=>$request->input('rfc'),
            'cotizacion_id'=>$request->input('cotizacion_id'),
            'usuario_id'=>$cotizacion->usuario_id,
            'address_from_me'=>null
        ])){

            if ($request->input('guardar')) {
                $newUserRemitente=\App\UserRemitente::create([
                    'cp'=>$request->input('cp'),
                    'alias'=>$request->input('alias'),
                    'calle'=>$request->input('calle'),
                    'colonia'=>$request->input('colonia'),
                    'referencia'=>$request->input('referencia'),
                    'num_interior'=>$request->input('num_interior'),
                    'num_exterior'=>$request->input('num_exterior'),
                    'ciudad'=>$request->input('ciudad'),
                    'estado'=>$request->input('estado'),
                    'estado_code'=>$request->input('estado_code'),
                    'empresa'=>$request->input('empresa'),
                    'nombre'=>$request->input('nombre'),
                    'apellido'=>$request->input('apellido'),
                    'email'=>$request->input('email'),
                    'telefono'=>$request->input('telefono'),
                    'rfc'=>$request->input('rfc'),
                    //'usuario_id'=>$cotizacion->usuario_id,
                    'usuario_id'=>$padre_id,
                ]);
            }else if($request->input('actualizar')){
                $userRemitente = \App\UserRemitente::find($request->input('id'));
                if(count($userRemitente)!=0){
                    $userRemitente->cp = $request->input('cp');
                    $userRemitente->alias = $request->input('alias');
                    $userRemitente->calle = $request->input('calle');
                    $userRemitente->colonia = $request->input('colonia');
                    $userRemitente->referencia = $request->input('referencia');
                    $userRemitente->num_interior = $request->input('num_interior');
                    $userRemitente->num_exterior = $request->input('num_exterior');
                    $userRemitente->ciudad = $request->input('ciudad');
                    $userRemitente->estado = $request->input('estado');
                    $userRemitente->estado_code = $request->input('estado_code');
                    $userRemitente->empresa = $request->input('empresa');
                    $userRemitente->nombre = $request->input('nombre');
                    $userRemitente->apellido = $request->input('apellido');
                    $userRemitente->email = $request->input('email');
                    $userRemitente->telefono = $request->input('telefono');
                    $userRemitente->rfc = $request->input('rfc');
                    $userRemitente->save();
                }
            }

            $cotizacion->estado = 1;
            $cotizacion->save();

            return response()->json(['message'=>'Remitente creado.',
                'remitente'=>$newObj], 200);
        }else{
            return response()->json(['error'=>'Error al crear el remitente.'], 500);
        }

        
    }

    public function storeDestino(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'cp'=>'required|string|min:5|max:5',
            'alias'=>'required|string|max:255',
            'calle'=>'required|string|min:2|max:24',
            'colonia'=>'required|string|min:2|max:30',
            'referencia'=>'required|string|max:25',
            'num_interior'=>'string|min:2|max:5',
            'num_exterior'=>'required|string|min:2|max:5',
            'ciudad'=>'required|string|min:2|max:30',
            'estado'=>'required|string|min:2|max:30',
            'estado_code'=>'required|string|min:2|max:30',
            'empresa'=>'string|min:2|max:28',
            'nombre'=>'required|string|min:2|max:14',
            'apellido'=>'required|string|min:2|max:14',
            'email'=>'required|email|string|max:255',
            'telefono'=>'required|numeric|digits:10',
            'rfc'=>'required|string|min:13|max:13',
            'cotizacion_id'=>'required|integer',
            'guardar'=>'required|boolean',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $cotizacion = \App\Cotizacion::find($request->input('cotizacion_id'));
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado != 1){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $padre_id = null;
        //Cargar el id del padre
        if($usuario->padre_id){
            $padre_id = $usuario->padre_id;
        }else{
            $padre_id = $usuario->id;
        }

        if($newObj=\App\Destino::create([
            'cp'=>$request->input('cp'),
            'alias'=>$request->input('alias'),
            'calle'=>$request->input('calle'),
            'colonia'=>$request->input('colonia'),
            'referencia'=>$request->input('referencia'),
            'num_interior'=>$request->input('num_interior'),
            'num_exterior'=>$request->input('num_exterior'),
            'ciudad'=>$request->input('ciudad'),
            'estado'=>$request->input('estado'),
            'estado_code'=>$request->input('estado_code'),
            'empresa'=>$request->input('empresa'),
            'nombre'=>$request->input('nombre'),
            'apellido'=>$request->input('apellido'),
            'email'=>$request->input('email'),
            'telefono'=>$request->input('telefono'),
            'rfc'=>$request->input('rfc'),
            'cotizacion_id'=>$request->input('cotizacion_id'),
            'usuario_id'=>$cotizacion->usuario_id,
            'address_to_me'=>null
        ])){

            if ($request->input('guardar')) {
                //$newUserDestino=\App\UserDestino::create([
                $newUserDestino=\App\UserRemitente::create([
                    'cp'=>$request->input('cp'),
                    'alias'=>$request->input('alias'),
                    'calle'=>$request->input('calle'),
                    'colonia'=>$request->input('colonia'),
                    'referencia'=>$request->input('referencia'),
                    'num_interior'=>$request->input('num_interior'),
                    'num_exterior'=>$request->input('num_exterior'),
                    'ciudad'=>$request->input('ciudad'),
                    'estado'=>$request->input('estado'),
                    'estado_code'=>$request->input('estado_code'),
                    'empresa'=>$request->input('empresa'),
                    'nombre'=>$request->input('nombre'),
                    'apellido'=>$request->input('apellido'),
                    'email'=>$request->input('email'),
                    'telefono'=>$request->input('telefono'),
                    'rfc'=>$request->input('rfc'),
                    //'usuario_id'=>$cotizacion->usuario_id,
                    'usuario_id'=>$padre_id,
                ]);
            }else if($request->input('actualizar')){
                //$userDestino = \App\UserDestino::find($request->input('id'));
                $userDestino = \App\UserRemitente::find($request->input('id'));
                if(count($userDestino)!=0){
                    $userDestino->cp = $request->input('cp');
                    $userDestino->alias = $request->input('alias');
                    $userDestino->calle = $request->input('calle');
                    $userDestino->colonia = $request->input('colonia');
                    $userDestino->referencia = $request->input('referencia');
                    $userDestino->num_interior = $request->input('num_interior');
                    $userDestino->num_exterior = $request->input('num_exterior');
                    $userDestino->ciudad = $request->input('ciudad');
                    $userDestino->estado = $request->input('estado');
                    $userDestino->estado_code = $request->input('estado_code');
                    $userDestino->empresa = $request->input('empresa');
                    $userDestino->nombre = $request->input('nombre');
                    $userDestino->apellido = $request->input('apellido');
                    $userDestino->email = $request->input('email');
                    $userDestino->telefono = $request->input('telefono');
                    $userDestino->rfc = $request->input('rfc');
                    $userDestino->save();
                }
            }

            $cotizacion->estado = 2;
            $cotizacion->save();

            return response()->json(['message'=>'Destino creado.',
                'destino'=>$newObj], 200);
        }else{
            return response()->json(['error'=>'Error al crear el destino.'], 500);
        }

            
    }

    public function storePaquete(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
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
            'cotizacion_id'=>'required|integer',
            //'usuario_id'=>'required|integer',
            'guardar'=>'required|boolean',
            //'flag_recoleccion'=>'required|integer',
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
        

        $cotizacion = \App\Cotizacion::find($request->input('cotizacion_id'));
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado != 2){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $remitente = \App\Remitente::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($remitente)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Remitente)'], 500);
        }

        $destino = \App\Destino::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($destino)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Destino)'], 500);
        }

        $padre_id = null;
        //Cargar el id del padre
        if($usuario->padre_id){
            $padre_id = $usuario->padre_id;
        }else{
            $padre_id = $usuario->id;
        }

        
        if($newObj=\App\Paquete::create([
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
            'cotizacion_id'=>$request->input('cotizacion_id'),
            'usuario_id'=>$cotizacion->usuario_id,
            'quote_shipment_id_me'=>null,
            'recoleccion'=>$request->input('flag_recoleccion'),
        ])){

            if ($request->input('guardar')) {
                $newUserPaquete=\App\UserPaquete::create([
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
                    'cotizacion_id'=>$request->input('cotizacion_id'),
                    //'usuario_id'=>$cotizacion->usuario_id,
                    'usuario_id'=>$padre_id,
                ]);
            }else if($request->input('actualizar')){
                $userPaquete = \App\UserPaquete::find($request->input('id'));
                if(count($userPaquete)!=0){
                    $userPaquete->alias = $request->input('alias');
                    $userPaquete->tipo = $request->input('tipo');
                    $userPaquete->alto = $request->input('alto');
                    $userPaquete->ancho = $request->input('ancho');
                    $userPaquete->largo = $request->input('largo');
                    $userPaquete->peso = $request->input('peso');
                    $userPaquete->peso_masa = $request->input('peso_masa');
                    $userPaquete->peso_vol = $request->input('peso_vol');
                    $userPaquete->descripcion = $request->input('descripcion');
                    $userPaquete->cantidad = $request->input('cantidad');
                    $userPaquete->valor_mercancia = $request->input('valor_mercancia');
                    $userPaquete->claveProdServ = $request->input('claveProdServ');
                    $userPaquete->descripcion_producto = $request->input('descripcion_producto');
                    $userPaquete->clave_unidad = $request->input('clave_unidad');
                    $userPaquete->nombre_unidad = $request->input('nombre_unidad');
                    $userPaquete->save();
                }
            }

            $cotizacion->estado = 3;
            $cotizacion->save();

            return response()->json(['message'=>'Paquete creado.',
                'paquete'=>$newObj], 200);
        }else{
            return response()->json(['error'=>'Error al crear el paquete.'], 500);
        }
  
    }

    public function cotizar(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo (Se quito del algoritmo)
        //Api_7 = CargoMart
        //Api_8 = Manuable

        //set_time_limit(500);

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'cotizacion_id'=>'required|integer'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $cotizacion = \App\Cotizacion::find($request->input('cotizacion_id'));
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado != 3){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $remitente = \App\Remitente::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($remitente)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Remitente)'], 500);
        }

        $destino = \App\Destino::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($destino)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Destino)'], 500);
        }

        $paquete = \App\Paquete::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($paquete)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Paquete)'], 500);
        }

        //Eliminar servicios previamente consultados
        DB::table('servicios')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        //Cargar el padre
        $padre = null;
        if($usuario->padre_id){
            $padre = \App\User::find($usuario->padre_id);
        }else{
            $padre = $usuario;
        }

        $paqueteria_tipo = 1;
        if($paquete->tipo == 'Sobre' || $paquete->tipo == 'Caja'){
            $paqueteria_tipo = 1;
        }else if($paquete->tipo == 'Tarima'){
            $paqueteria_tipo = 2;
        }

        
        //Teiker
        $paqueteria=\App\Paqueteria::where('usuario_id',$padre->id)
            ->where('tipo',$paqueteria_tipo)
            ->where('api',5) //Teiker
            ->first();

        $responseTK = null;
        $resultadosTK = [];

        if( 
            $paqueteria && 
            (
                $paqueteria->Estafeta == 1 || $paqueteria->RedPack == 1 || $paqueteria->_99Minutos == 1 || 
                $paqueteria->AmPm == 1 || $paqueteria->PaqueteExpress == 1 || $paqueteria->FedEx == 1 ||
                $paqueteria->JTExpress == 1 || $paqueteria->DHL == 1 || $paqueteria->TresGuerras == 1
            )
        ){

            $responseTK = $this->_cotizarTK(
                $remitente->cp,

                $destino->cp,

                $paquete->tipo,
                $paquete->descripcion,
                $paquete->largo,
                $paquete->alto,
                $paquete->ancho,
                $paquete->peso_masa
                
            );

            if ($responseTK['status'] == 200) {

                $tarifas = [];
                foreach ($responseTK['teiker'] as $key => $value) {
                    if (is_numeric($key)) {
                        $tarifas[] = $value;
                    }
                }

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;

                    $proveedor_nom = null;

                    $flag_validado = false;

                    $imagen = strtolower($proveedor->imagen);
                    $Cobertura = strtolower($proveedor->Cobertura);

                    if(strstr($imagen, 'fedex') && $paqueteria->FedEx == 1){
                        $proveedor_nom = 'FedEx';
                        if(
                            strstr($Cobertura, 'terrestre') ||
                            strstr($Cobertura, 'normal')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') ||
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'dhl') && $paqueteria->DHL == 1){
                        $proveedor_nom = 'DHL';
                        if(strstr($Cobertura, 'domestic')){
                            $servicio_tipo_aux = 'especial';
                            $flag_validado = true;
                        }/*else if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }*/
                    }else if(strstr($imagen, 'redpack') && $paqueteria->RedPack == 1){
                        $proveedor_nom = 'RedPack';
                        if(
                            strstr($Cobertura, 'terrestre') ||
                            strstr($Cobertura, 'normal')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'pe.png') && $paqueteria->PaqueteExpress == 1){
                        $proveedor_nom = 'PaqueteExpress';
                        if(
                            $proveedor->Cobertura == 'Paquetexpress Terrestre Sin Recolección' ||
                            $proveedor->Cobertura == 'Paquetexpress Carga Consolidada sin Recolección'
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            $proveedor->Cobertura == 'Paquetexpress Terrestre' ||
                            $proveedor->Cobertura == 'Paquetexpress Carga Consolidada' 
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'jt.png') && $paqueteria->JTExpress == 1){
                        $proveedor_nom = 'JTExpress';
                        if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') ||
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'estafeta') && $paqueteria->Estafeta == 1){
                        $proveedor_nom = 'Estafeta';
                        if(
                            strstr($Cobertura, 'terrestre') || 

                            strstr($Cobertura, 'estafeta carga consolidada') || 
                            strstr($Cobertura, 'ltl')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') || 
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'tresguerras') && $paqueteria->TresGuerras == 1){
                        $proveedor_nom = 'TresGuerras';
                        if( 
                            strstr($Cobertura, 'tresguerras terrestre') || 
                            strstr($Cobertura, 'tresguerras paquetería') || 

                            strstr($Cobertura, 'tresguerras carga consolidada') || 
                            strstr($Cobertura, 'tresguerras ltl'
                            
                        )){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'aut paq') || 

                            strstr($Cobertura, 'tresguerras aut ltl'
                        )){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, '99minutos.png') && $paqueteria->_99Minutos == 1){
                        $proveedor_nom = '99Minutos';
                        if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }

                    if($flag_validado){
                        $resul = (object) [
                            'api' => 5,
                            'api_proveedor' => 'Teiker',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->Cobertura,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => intval($proveedor->Precio),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->Dias,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => $proveedor,
                            'api_6' => null,
                            'api_7' => null,
                            'api_8' => null

                        ];

                        array_push($resultadosTK,$resul);
                    }
                }
    
            }

        }

        //CargoMart (solo trabaja con PaqueteExpress)
        $paqueteria=\App\Paqueteria::where('usuario_id',$padre->id)
            ->where('tipo',$paqueteria_tipo)
            ->where('api',7) //CargoMart
            ->first();

        $responseCM = null;
        $resultadosCM = [];

        if( 
            $paqueteria && 
            (
                $paqueteria->PaqueteExpress == 1 
            )
        ){

            $responseCM = $this->_cotizarCM(

                $remitente->cp,
                $remitente->colonia,
                $remitente->estado,

                $destino->cp,
                $destino->colonia,
                $destino->estado,

                $paquete->tipo,
                $paquete->peso, //peso a cotizar
                $paquete->largo,
                $paquete->ancho,
                $paquete->alto

            );

            if ($responseCM['status'] == 200) {

                $tarifas = $responseCM['cargomart']->body->response->data->quotations;

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $resul = (object) [
                        'api' => 7,
                        'api_proveedor' => 'CargoMart',
                        'proveedor' => "PaqueteExpress",
                        'servicio_tipo' => $proveedor->serviceName,
                        'servicio_tipo_aux' => $proveedor->serviceName,
                        'precio' => ceil($proveedor->amount->totalAmnt),
                        'comision' => null,
                        'total' => null,
                        'detalle' => $proveedor->serviceInfoDescr,
                        'api_1' => null,
                        'api_2' => null,
                        'api_3' => null,
                        'api_4' => null,
                        'api_5' => null,
                        'api_6' => null,
                        'api_7' => $proveedor,
                        'api_8' => null
                    ];

                    array_push($resultadosCM,$resul);
                    
                }
            }
            
        }

        //Manuable
        $paqueteria=\App\Paqueteria::where('usuario_id',$padre->id)
            ->where('tipo',$paqueteria_tipo)
            ->where('api',8) //Manuable
            ->first();

        $responseMan = null;
        $resultadosMan = [];

        if( 
            $paqueteria && 
            (
                $paqueteria->Estafeta == 1 ||
                $paqueteria->FedEx == 1 || 
                $paqueteria->DHL == 1 
            )
        ){

            $proveedoresMan = [
                [
                    'Estafeta',
                    'Estafeta',
                ],
                [
                    'FEDEX',
                    'FedEx',
                ],
                [
                    'DHL',
                    'DHL',
                ],
            ];

            $resultadosMan = [];

            $responseMan = null;
            $responseMan = $this->_cotizarManRender(
                $remitente->cp,
                $destino->cp,
                $paquete->alto,
                $paquete->largo,
                $paquete->ancho,
                $paquete->peso_masa
                
            );

            if ($responseMan['status'] == 200) {

                $tarifas = $responseMan['manuable']->data;

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;
                    if($proveedor->service == "standard"){
                        $servicio_tipo_aux = "estandar";
                    }else if($proveedor->service == "express"){
                        $servicio_tipo_aux = "express";
                    }

                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresMan); $j++) { 
                        if($proveedor->carrier == $proveedoresMan[$j][0]){
                            $proveedor_nom = $proveedoresMan[$j][1];
                        }
                    }

                    $paqueteria_flag = false;
                    if($proveedor_nom == 'Estafeta' && $paqueteria->Estafeta == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'FedEx' && $paqueteria->FedEx == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'DHL' && $paqueteria->DHL == 1){
                        $paqueteria_flag = true;
                    }

                    if($servicio_tipo_aux && $proveedor_nom && $paqueteria_flag){

                        $resul = (object) [
                            'api' => 8,
                            'api_proveedor' => 'Manuable',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->service,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->total_amount),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->shipping_type,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => null,
                            'api_6' => null,
                            'api_7' => null,
                            'api_8' => $proveedor
                        ];

                        
                        array_push($resultadosMan,$resul);
                        
                        
                    
                    }
                    
                }
                
            }

        }

        //pak2go
        $paqueteria=\App\Paqueteria::where('usuario_id',$padre->id)
            ->where('tipo',$paqueteria_tipo)
            ->where('api',4) //pak2go
            ->first();

        $responseP2G = null;
        $resultadosP2G = [];

        if( 
            $paqueteria && 
            (
                $paqueteria->Estafeta == 1 || 
                $paqueteria->_99Minutos == 1 ||
                $paqueteria->PaqueteExpress == 1 ||
                $paqueteria->FedEx == 1 || 
                $paqueteria->DHL == 1 
            )
        ){

            $proveedoresP2G = [
                [
                    'ESTAFETA',
                    'Estafeta',
                ],
                [
                    'MINUTOS99',
                    '99Minutos',
                ],
                [
                    'PAQUETEXPRESS',
                    'PaqueteExpress',
                ],
                [
                    'FEDEX',
                    'FedEx',
                ],
                [
                    'DHL',
                    'DHL',
                ],
                [
                    'TRESGUERRAS',
                    'TresGuerras',
                ]
            ];

            $responseP2G = $this->_cotizarP2G(

                $remitente->cp,
                $destino->cp,

                $destino->colonia,

                $paquete->peso_masa,
                $paquete->alto,
                $paquete->ancho,
                $paquete->largo,
                $paquete->tipo
                
            );

            if ($responseP2G['status'] == 200) {

                $tarifas = $responseP2G['pak2go'];

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;

                    $service_level_name = strtolower($proveedor->service_level_name);
                    $service_level_code = strtolower($proveedor->service_level_code);

                    if(
                        strstr($service_level_name, 'standard') ||
                        strstr($service_level_code, 'standard') ||
                        strstr($service_level_name, 'tarima') ||
                        strstr($service_level_code, 'tarima') 
                    ){
                        if(strstr($service_level_name, 'especial')){
                            $servicio_tipo_aux = "especial";
                        }else{
                            $servicio_tipo_aux = "estandar";
                        }
                        
                    }else if(
                        strstr($service_level_name, 'express') ||
                        strstr($service_level_code, 'express')
                    ){
                        $servicio_tipo_aux = "express";
                    }else if($proveedor->provider == "MINUTOS99"){
                        $servicio_tipo_aux = "estandar";
                    }

                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresP2G); $j++) { 
                        if($proveedor->provider == $proveedoresP2G[$j][0]){
                            $proveedor_nom = $proveedoresP2G[$j][1];
                        }
                    }

                    $paqueteria_flag = false;
                    if($proveedor_nom == 'Estafeta' && $paqueteria->Estafeta == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == '99Minutos' && $paqueteria->_99Minutos == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'PaqueteExpress' && $paqueteria->PaqueteExpress == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'FedEx' && $paqueteria->FedEx == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'DHL' && $paqueteria->DHL == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'TresGuerras' && $paqueteria->TresGuerras == 1){
                        $paqueteria_flag = true;
                    }

                    if($servicio_tipo_aux && $proveedor_nom && $paqueteria_flag){

                        $resul = (object) [
                            'api' => 4,
                            'api_proveedor' => 'Pak2Go',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->service_level_name,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->total_pricing),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->service_level_code,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => $proveedor,
                            'api_5' => null,
                            'api_6' => null,
                            'api_7' => null,
                        ];

                        array_push($resultadosP2G,$resul);

                    }
                    
                }

                
            }

        }
        

        $proveedoresTotales = [
            'Estafeta',
            'RedPack',
            '99Minutos',
            'AmPm',
            'PaqueteExpress',
            'FedEx',
            'JTExpress',
            'DHL',
            'TresGuerras',
        ];

        $proveedores = [];

        for ($i=0; $i < count($proveedoresTotales); $i++) { 

            //Teiker
            for ($j=0; $j < count($resultadosTK); $j++) { 
                if ($proveedoresTotales[$i] == $resultadosTK[$j]->proveedor) {
                    array_push($proveedores, $resultadosTK[$j]);
                }
            }

            //CargoMart
            for ($j=0; $j < count($resultadosCM); $j++) { 
                if ($proveedoresTotales[$i] == $resultadosCM[$j]->proveedor) {
                    array_push($proveedores, $resultadosCM[$j]);
                }
            } 

            //Manuable
            for ($j=0; $j < count($resultadosMan); $j++) { 
                if ($proveedoresTotales[$i] == $resultadosMan[$j]->proveedor ) {
                    array_push($proveedores, $resultadosMan[$j]);
                }
            }

            //Pak2Go
            for ($j=0; $j < count($resultadosP2G); $j++) { 
                if ($proveedoresTotales[$i] == $resultadosP2G[$j]->proveedor ) {
                    array_push($proveedores, $resultadosP2G[$j]);
                }
            }
        }

        //agregar la ganancia
        for ($i=0; $i < count($proveedores); $i++) { 
            //$proveedores[$i]->comision = $this->_calculoComision($paquete->peso,$proveedores[$i]->precio);

            if($paquete->tipo == 'Sobre' || $paquete->tipo == 'Caja'){

                if ($padre->tipo_comision === 'fijo') {
                    $comision = $padre->comision;

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->comision;

                } else if ($padre->tipo_comision === 'porcentaje') {
                    $comision = ($proveedores[$i]->precio * $padre->comision / 100);

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->precio + $proveedores[$i]->comision;
                } else {
                    //adicional
                    $comision = $padre->comision;

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->precio + $proveedores[$i]->comision;
                }


            }else if($paquete->tipo == 'Tarima'){

                if ($padre->tipo_comision2 === 'fijo') {
                    $comision = $padre->comision2;

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->comision;

                } else if ($padre->tipo_comision2 === 'porcentaje') {
                    $comision = ($proveedores[$i]->precio * $padre->comision2 / 100);

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->precio + $proveedores[$i]->comision;
                } else {
                    //adicional
                    $comision = $padre->comision2;

                    $proveedores[$i]->comision = ceil($comision);
                    $proveedores[$i]->total = $proveedores[$i]->precio + $proveedores[$i]->comision;
                }

            }
            
            

            $api_1 = null;
            $api_2 = null;
            $api_3 = null;
            $api_4 = null;
            $api_5 = null;
            $api_6 = null;
            $api_7 = null;
            $api_8 = null;

            
            if ($proveedores[$i]->api == 5) {
                $api_1 = null;
                $api_2 = null;
                $api_3 = null;
                $api_4 = null;
                $api_5 = json_encode($proveedores[$i]->api_5);
                $api_6 = null;
                $api_7 = null;
                $api_8 = null;
            }

            if ($proveedores[$i]->api == 6) {
                $api_1 = null;
                $api_2 = null;
                $api_3 = null;
                $api_4 = null;
                $api_5 = null;
                $api_6 = json_encode($proveedores[$i]->api_6);
                $api_7 = null;
                $api_8 = null;
            }

            if ($proveedores[$i]->api == 7) {
                $api_1 = null;
                $api_2 = null;
                $api_3 = null;
                $api_4 = null;
                $api_5 = null;
                $api_6 = null;
                $api_7 = json_encode($proveedores[$i]->api_7);
                $api_8 = null;
            }

            if ($proveedores[$i]->api == 8) {
                $api_1 = null;
                $api_2 = null;
                $api_3 = null;
                $api_4 = null;
                $api_5 = null;
                $api_6 = null;
                $api_7 = null;
                $api_8 = json_encode($proveedores[$i]->api_8);
            }

            if ($proveedores[$i]->api == 4) {
                $api_1 = null;
                $api_2 = null;
                $api_3 = null;
                $api_4 = json_encode($proveedores[$i]->api_4);
                $api_5 = null;
                $api_6 = null;
                $api_7 = null;
                $api_8 = null;
            }

            $newObj=\App\Servicio::create([
                'api'=>$proveedores[$i]->api,
                'api_proveedor'=>$proveedores[$i]->api_proveedor,
                'proveedor'=>$proveedores[$i]->proveedor,
                'servicio_tipo'=>$proveedores[$i]->servicio_tipo,
                'servicio_tipo_aux'=>$proveedores[$i]->servicio_tipo_aux,
                'precio'=>$proveedores[$i]->precio,
                'comision'=>$proveedores[$i]->comision,
                'total'=>$proveedores[$i]->total,
                'detalle'=>$proveedores[$i]->detalle,
                'api_1'=>$api_1,
                'api_2'=>$api_2,
                'api_3'=>$api_3,
                'api_4'=>$api_4,
                'api_5'=>$api_5,
                'api_6'=>$api_6,
                'api_7'=>$api_7,
                'api_8'=>$api_8,
                'cotizacion_id'=>$request->input('cotizacion_id'),
                'usuario_id'=>$cotizacion->usuario_id
            ]);
        }

        $proveedoresBaseDatos = \App\Servicio::
            where("cotizacion_id", $request->input('cotizacion_id'))->get();

        $paqueteria_servicios = \App\PaqueteriaServicio::all();

        for ($i=0; $i < count($proveedoresBaseDatos); $i++) { 
            
            if ($proveedoresBaseDatos[$i]->api_5) {
                $proveedoresBaseDatos[$i]->api_5 = json_decode($proveedoresBaseDatos[$i]->api_5);
            }
            if ($proveedoresBaseDatos[$i]->api_6) {
                $proveedoresBaseDatos[$i]->api_6 = json_decode($proveedoresBaseDatos[$i]->api_6);
            }
            if ($proveedoresBaseDatos[$i]->api_7) {
                $proveedoresBaseDatos[$i]->api_7 = json_decode($proveedoresBaseDatos[$i]->api_7);
            }
            if ($proveedoresBaseDatos[$i]->api_8) {
                $proveedoresBaseDatos[$i]->api_8 = json_decode($proveedoresBaseDatos[$i]->api_8);
            }
            if ($proveedoresBaseDatos[$i]->api_4) {
                $proveedoresBaseDatos[$i]->api_4 = json_decode($proveedoresBaseDatos[$i]->api_4);
            }

            $proveedoresBaseDatos[$i]->usuario_id = null;

            if ($proveedoresBaseDatos[$i]->proveedor == 'Estafeta') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/ESTAFETA.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'RedPack') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/REDPACK.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == '99Minutos') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/99MINUTOS.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'AmPm') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/AMPM.jpg';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'PaqueteExpress') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/PAQUETE.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'FedEx') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/FEDEX.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'JTExpress') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/EXPRESS.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'DHL') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/DHL.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'TresGuerras') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/TRESGUERRAS.png';
            }

            $proveedoresBaseDatos[$i]->nombre_mostrar = null;
            $nombreMostrar = null;
            for ($j=0; $j < count($paqueteria_servicios); $j++) { 
                if(
                    (
                        $proveedoresBaseDatos[$i]->api == $paqueteria_servicios[$j]->api &&
                        $proveedoresBaseDatos[$i]->proveedor == $paqueteria_servicios[$j]->nombre_transportista &&
                        $proveedoresBaseDatos[$i]->servicio_tipo_aux == $paqueteria_servicios[$j]->tipo_servicio
                    ) ||
                    (
                        $proveedoresBaseDatos[$i]->api == $paqueteria_servicios[$j]->api &&
                        $proveedoresBaseDatos[$i]->proveedor == "DHL" &&
                        $proveedoresBaseDatos[$i]->servicio_tipo_aux == "especial" &&
                        $paqueteria_servicios[$j]->nombre_transportista == "DHL" &&
                        $paqueteria_servicios[$j]->tipo_servicio == "estandar"
                    )

                ){
                    $nombreMostrar = $paqueteria_servicios[$j]->nombre_mostrar ? : $paqueteria_servicios[$j]->nombre_transportista.' '.$paqueteria_servicios[$j]->tipo_servicio;
                }
            }
            $proveedoresBaseDatos[$i]->nombre_mostrar = $nombreMostrar;
        }

        $count_resultados = count($proveedoresBaseDatos);


        return response()->json([
            'message'=>$count_resultados.' servicios disponibles.',
            'servicios'=>$proveedoresBaseDatos,
            'responseTK'=>$responseTK,
            'responseCM'=>$responseCM,
            'responseMan'=>$responseMan,
            'responseP2G'=>$responseP2G,

        ], 200);

    }

    public function selServicio(Request $request)
    {
        //para pruebas
        //return response()->json(['error'=>'Funcion desactivada'], 500);

        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }
        
        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'servicio_id'=>'required|integer',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $servicio=\App\Servicio::find($request->input('servicio_id'));
        if (count($servicio)==0)
        {
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        $cotizacion = \App\Cotizacion::find($servicio->cotizacion_id);
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado != 3 && $cotizacion->estado != 4){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        //resset de serv previamente seleccionados
        DB::table('servicios')
            ->where('cotizacion_id', $servicio->cotizacion_id)
            ->update(['bandera_compra' => 0]);

        //seleccionar servicio
        $servicio->bandera_compra = 1;
        $servicio->save();

        //update de estado de la cotizacion
        $cotizacion->estado = 4;
        $cotizacion->save();

        return response()->json([
            'message'=>'Servicio seleccionado.',
        ], 200);

    }

    public function cancelarCotizacion(Request $request)
    {
        /*$resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }*/
        
        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'cotizacion_id'=>'required|integer',
            'bandera'=>'required|integer',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $cotizacion = \App\Cotizacion::find($request->input('cotizacion_id'));
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado == 5){
            return response()->json(['error'=>'Flujo inválido (Ya se realizó la compra)'], 500);
        }

        if($cotizacion->estado == 6){
            return response()->json(['error'=>'Flujo inválido (Saldo recargado al cliente por operación previa)'], 500);
        }

        if($cotizacion->estado == 4 && $request->input('bandera') == 0){
            return response()->json([
                'message'=>'Cotización a la espera de pago.',
            ], 200);
        }

        //Eliminar el flujo previo
        DB::table('remitentes')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        DB::table('destinos')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        DB::table('paquetes')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        //Eliminar servicios preoviamente consultados
        DB::table('servicios')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        $cotizacion->delete();

        return response()->json([
            'message'=>'Cotización cancelada.',
        ], 200);

    }

    public function pagarServicio(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->status != 1) {
            return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        }
        
        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'servicio_id'=>'required|integer',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $servicio=\App\Servicio::find($request->input('servicio_id'));
        if (count($servicio)==0)
        {
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        if($servicio->bandera_compra != 1){
            return response()->json(['error'=>'Flujo inválido (Servicio no seleccionado)'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'TDD/TDC') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante TDD/TDC.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'Saldo') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante Saldo de su monedero.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'PayPal') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante PayPal.'], 500);
        }

        $cotizacion = \App\Cotizacion::find($servicio->cotizacion_id);
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado == 5){
            return response()->json(['error'=>'Flujo inválido (Ya se realizó la compra)'], 500);
        }

        if($cotizacion->estado != 4){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        //Pagar con el saldo de la cuenta padre
        if($usuario->padre_id){
            $usuario_padre=\App\User::find($usuario->padre_id);

            if ($servicio->total > $usuario_padre->saldo) {
                return response()->json(['error'=>'Saldo insuficiente'], 500);
            }
    
            $usuario_padre->saldo = $usuario_padre->saldo - $servicio->total;
            $usuario_padre->save();

            $usuario_saldo_actual = $usuario_padre->saldo;
        }else{
            if ($servicio->total > $usuario->saldo) {
                return response()->json(['error'=>'Saldo insuficiente'], 500);
            }
    
            $usuario->saldo = $usuario->saldo - $servicio->total;
            $usuario->save();

            $usuario_saldo_actual = $usuario->saldo;
        }

        

        $servicio->estado_pago = 'Aprobado';
        $servicio->api_tipo_pago = 'Saldo';
        $servicio->save();

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 1, //compra de guia
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $servicio->total,
            'saldo' => $usuario_saldo_actual,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Aprobado',
            'api_tipo_pago' => 'Saldo',
            'conekta_id' => null,
            'servicio_id' => $servicio->id,
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]);

        return response()->json([
            'message'=>'Servicio pagado.',
        ], 200);

    }

    public function pagarServicioPayPal(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // if ($usuario->status != 1) {
        //     return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        // }
        
        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'servicio_id'=>'required|integer',
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $servicio=\App\Servicio::find($request->input('servicio_id'));
        if (count($servicio)==0)
        {
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        if($servicio->bandera_compra != 1){
            return response()->json(['error'=>'Flujo inválido (Servicio no seleccionado)'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'TDD/TDC') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante TDD/TDC.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'Saldo') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante Saldo de su monedero.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'PayPal') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante PayPal.'], 500);
        }

        $cotizacion = \App\Cotizacion::find($servicio->cotizacion_id);
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado == 5){
            return response()->json(['error'=>'Flujo inválido (Ya se realizó la compra)'], 500);
        }

        if($cotizacion->estado != 4){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $servicio->estado_pago = 'Aprobado';
        $servicio->api_tipo_pago = 'PayPal';
        $servicio->save();

        //saldo de la cuenta padre
        if($usuario->padre_id){
            $usuario_padre=\App\User::find($usuario->padre_id);

            $usuario_saldo_actual = $usuario_padre->saldo;
        }else{

            $usuario_saldo_actual = $usuario->saldo;
        }

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 1, //compra de guia
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $servicio->total,
            'saldo' => $usuario_saldo_actual,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Aprobado',
            'api_tipo_pago' => 'PayPal',
            'conekta_id' => null,
            'servicio_id' => $servicio->id,
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]);

        return response()->json([
            'message'=>'Servicio pagado.',
        ], 200);

    }

    public function storeGuia(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable

        //set_time_limit(500);

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            //'cotizacion_id'=>'required|integer',
            'servicio_id'=>'required|integer'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $servicio = \App\Servicio::find($request->input('servicio_id'));
        if(count($servicio)==0){
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        if($servicio->bandera_compra != 1){
            return response()->json(['error'=>'Flujo inválido (Servicio no seleccionado)'], 500);
        }

        if($servicio->estado_pago != 'Aprobado'){
            return response()->json(['error'=>'Flujo inválido (El servicio no tiene un pago procesado)'], 500);
        }

        $cotizacion = \App\Cotizacion::find($servicio->cotizacion_id);
        if(count($cotizacion)==0){
            return response()->json(['error'=>'Cotización no encontrada'], 500);
        }

        if($cotizacion->estado == 5){
            return response()->json(['error'=>'Flujo inválido (Ya se realizó la compra)'], 500);
        }

        if($cotizacion->estado != 4){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $remitente = \App\Remitente::where("cotizacion_id", $servicio->cotizacion_id)->first();
        if(count($remitente)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Remitente)'], 500);
        }

        $destino = \App\Destino::where("cotizacion_id", $servicio->cotizacion_id)->first();
        if(count($destino)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Destino)'], 500);
        }

        $paquete = \App\Paquete::where("cotizacion_id", $servicio->cotizacion_id)->first();
        if(count($paquete)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Paquete)'], 500);
        }

        //Crear guia en pendiente
        $newObj=\App\Guia::create([
            'guia'=>null,
            'estado'=>0, //pendiente
            'api'=>$servicio->api,
            'api_proveedor'=>$servicio->api_proveedor,
            'proveedor'=>$servicio->proveedor,
            'servicio_tipo'=>$servicio->servicio_tipo,
            'servicio_tipo_aux'=>$servicio->servicio_tipo_aux,
            'precio'=>$servicio->precio,
            'comision'=>$servicio->comision,
            'total'=>$servicio->total,
            'detalle'=>$servicio->detalle,
            'api_1'=>$servicio->api_1,
            'api_2'=>$servicio->api_2,
            'api_3'=>$servicio->api_3,
            'api_4'=>$servicio->api_4,
            'api_5'=>$servicio->api_5,
            'api_6'=>$servicio->api_6,
            'api_7'=>$servicio->api_7,
            'api_8'=>$servicio->api_8,
            'usuario_id'=>$cotizacion->usuario_id,
            'remitente_id'=>$remitente->id,
            'destino_id'=>$destino->id,
            'paquete_id'=>$paquete->id,
            'pdf'=>null,
            'purchase_id_me'=>null,
            'purchase_status_me'=>null,
            'estado_pago'=>$servicio->estado_pago,
            'api_tipo_pago'=>$servicio->api_tipo_pago,
            'conekta_id'=>$servicio->conekta_id,
            'bandera_reembolso'=>null,
            'shipping_id'=>null,
            'tipo'=>1,
        ]);

        $cotizacion->estado = 5;
        $cotizacion->save();

        //pruebas
        // return response()->json([
        //     'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
        // ], 500);

        if ($servicio->api == 5) {
            //Comprar con Teiker

            $servicio->api_5 = json_decode($servicio->api_5);

            $responseTK = $this->_ordenarTK(

                $servicio->api_5->TipoTarifa,

                $remitente->nombre.' '.$remitente->apellido,
                $remitente->empresa,
                $remitente->telefono,
                $remitente->estado_code,
                $remitente->ciudad,
                $remitente->colonia,
                $remitente->cp,
                $remitente->calle,
                $remitente->num_interior,
                $remitente->num_exterior,
                $remitente->referencia,

                $destino->nombre.' '.$destino->apellido,
                $destino->empresa,
                $destino->telefono,
                $destino->estado_code,
                $destino->ciudad,
                $destino->colonia,
                $destino->cp,
                $destino->calle,
                $destino->num_interior,
                $destino->num_exterior,
                $destino->referencia,

                $paquete->tipo,
                $paquete->descripcion,
                $paquete->largo,
                $paquete->alto,
                $paquete->ancho,
                $paquete->peso,
                $paquete->recoleccion
            );

            if ($responseTK['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseTK['teiker']->IdEnvio;
                $newObj->estado = 1; //creada 
                $newObj->pdf = $responseTK['teiker']->PDF;
                $newObj->save();

                $newObj->api_5 = $servicio->api_5;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                file_put_contents('log_guias.txt', print_r($responseTK, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseTK'=>$responseTK
                ], 500);
            }
        }

        if ($servicio->api == 6) {
            //Comprar con EnviaTodo

            $servicio_api_6_aux = $servicio->api_6;
            $servicio->api_6 = json_decode($servicio->api_6);

            $responseET = $this->_ordenarET(
                $servicio_api_6_aux,
                $servicio->api_6->uuid
            );

            if ($responseET['status'] == 200  && $responseET['envia_todo']->data->status_name == "GUÍA GENERADA") {

                //Pasar guia a creada
                $newObj->guia = $responseET['envia_todo']->data->order_detail->order->guide->tracking_id;
                $newObj->estado = 1; //creada 
                $newObj->pdf = $responseET['envia_todo']->data->order_detail->order->guide->label;
                $newObj->save();

                $newObj->api_6 = $servicio->api_6;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                file_put_contents('log_guias.txt', print_r($responseET, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseET'=>$responseET
                ], 500);
            }
        }

        if ($servicio->api == 7) {
            //Comprar con CargoMart

            $servicio->api_7 = json_decode($servicio->api_7);

            $responseCM = $this->_ordenarCM(

                $servicio->api_7->id,

                $remitente->nombre.' '.$remitente->apellido,
                $remitente->empresa,
                $remitente->telefono,
                $remitente->estado_code,
                $remitente->ciudad,
                $remitente->colonia,
                $remitente->cp,
                $remitente->calle,
                $remitente->num_interior,
                $remitente->num_exterior,
                $remitente->referencia,

                $destino->nombre.' '.$destino->apellido,
                $destino->empresa,
                $destino->telefono,
                $destino->estado_code,
                $destino->ciudad,
                $destino->colonia,
                $destino->cp,
                $destino->calle,
                $destino->num_interior,
                $destino->num_exterior,
                $destino->referencia,

                $paquete->tipo,
                $paquete->descripcion, //$paquete->descripcion_producto
                $paquete->largo,
                $paquete->alto,
                $paquete->ancho,
                $paquete->peso,
                $paquete->claveProdServ,
                $paquete->valor_mercancia
            );

            file_put_contents('log_guias.txt', print_r($responseCM, true), FILE_APPEND);

            if ($responseCM['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseCM['cargomart']->body->response->data->guiaNo;
                //$newObj->guia = $responseCM['cargomart']->body->response->data->data;
                $newObj->estado = 1; //creada 
                //$newObj->pdf = null;
                $newObj->save();

                $newObj->api_7 = $servicio->api_7;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                //file_put_contents('log_guias.txt', print_r($responseCM, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseCM'=>$responseCM
                ], 500);
            }
        }

        if ($servicio->api == 8) {
            //Comprar con Manuable

            $servicio->api_8 = json_decode($servicio->api_8);

            $responseMan = $this->_ordenarManRender(
            
                $remitente->nombre.' '.$remitente->apellido,
                $remitente->calle,
                $remitente->colonia,
                $remitente->num_exterior,
                $remitente->ciudad,
                $remitente->estado,
                $remitente->telefono,
                $remitente->referencia,
                
                $destino->nombre.' '.$destino->apellido,
                $destino->calle,
                $destino->colonia,
                $destino->num_exterior,
                $destino->ciudad,
                $destino->estado,
                $destino->telefono,
                $destino->referencia,
    
                $paquete->valor_mercancia,
                $paquete->descripcion, //$paquete->descripcion_producto
    
                $servicio->api_8->uuid
            );

            file_put_contents('log_guias.txt', print_r($responseMan, true), FILE_APPEND);

            if ($responseMan['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseMan['manuable']->data->tracking_number;
                $newObj->estado = 1; //creada 
                $newObj->pdf = $responseMan['manuable']->data->label_url;
                $newObj->save();

                $newObj->api_8 = $servicio->api_8;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                //file_put_contents('log_guias.txt', print_r($responseMan, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseMan'=>$responseMan
                ], 500);
            }
        }

        if ($servicio->api == 4) {
            //Comprar con Pak2Go

            $servicio->api_4 = json_decode($servicio->api_4);

            $responseP2G = $this->_envioP2G(

                $remitente->estado,
                $remitente->ciudad,
                $remitente->nombre.' '.$remitente->apellido,
                $remitente->cp,
                $remitente->calle.' '.$remitente->num_exterior, //address1
                $remitente->empresa,
                $remitente->colonia, //address2
                $remitente->telefono,
                $remitente->rfc,

                $paquete->peso_masa,
                $paquete->alto,
                $paquete->ancho,
                $paquete->largo,
                $paquete->descripcion, //$paquete->descripcion_producto
                $paquete->claveProdServ,
                $paquete->tipo,
                
                $destino->estado,
                $destino->ciudad,
                $destino->nombre.' '.$destino->apellido,
                $destino->cp,
                $destino->calle.' '.$destino->num_exterior, //address1
                $destino->empresa,
                $destino->colonia, //address2
                $destino->telefono,
                $destino->rfc,
                $destino->referencia
    
            );

            file_put_contents('log_guias.txt', print_r($responseP2G, true), FILE_APPEND);

            if ($responseP2G['status'] == 200) {

                $response = $responseP2G['pak2go'];

                $envioSeleccionado = null;

                if(property_exists($response, 'included') && is_array($response->included)){

                    for ($i=0; $i < count($response->included); $i++) { 
                        if(
                            $response->included[$i]->type == "rates" && 
                            $response->included[$i]->attributes->service_level_name == $servicio->api_4->service_level_name &&
                            $response->included[$i]->attributes->service_level_code == $servicio->api_4->service_level_code 
                        ){
                            $envioSeleccionado = $response->included[$i];
                            break;
                        }
                    }

                }

                if($envioSeleccionado){

                    $response2P2G = $this->_ordenarP2G(

                        $envioSeleccionado->id
            
                    );

                    file_put_contents('log_guias.txt', print_r($response2P2G, true), FILE_APPEND);

                    if ($response2P2G['status'] == 200 && $response2P2G['pak2go']->data->attributes->status != "ERROR") {

                        //Pasar guia a creada
                        $newObj->guia = $response2P2G['pak2go']->data->attributes->tracking_number;
                        $newObj->estado = 1; //creada 
                        $newObj->pdf = $response2P2G['pak2go']->data->attributes->label_url;
                        $newObj->save();

                        $newObj->api_4 = $servicio->api_4;
                        $newObj->usuario_id = null;
                        $newObj->estado = 'Creada';

                        return response()->json([
                            'message'=>'Guía creada.',
                            //'guia'=>$newObj,
                            'guia'=>$newObj->guia,
                        ], 200);

                    }

                    try {
                        $this->emailGuiaPendiente($newObj->id); 
                    } catch (Exception $e) {
                        
                    }

                    return response()->json([
                        'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                        'response2P2G'=>$response2P2G
                    ], 500);

                }


            }

            try {
                $this->emailGuiaPendiente($newObj->id); 
            } catch (Exception $e) {
                
            }

            return response()->json([
                'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                'responseP2G'=>$responseP2G
            ], 500);
        }
    }

    public function pagoPendiente(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }
        
        $cotizaciones = \App\Cotizacion::
            where('estado',4)   
            ->whereHas('servicios', function ($query) {
                $query->where('bandera_compra',1)
                    ->where(function ($query) {
                        $query
                            ->whereNull('estado_pago')
                            ->orwhere('estado_pago','Pendiente');
                    });
            })
            ->with(['servicios' => function ($query) {
                $query->where('bandera_compra',1)
                    ->where(function ($query) {
                        $query
                            ->whereNull('estado_pago')
                            ->orwhere('estado_pago','Pendiente');
                    });
            }])
            ->where("usuario_id", $usuario->id)
            ->orderBy('id', 'desc')
            ->get();

        if(count($cotizaciones)==0){
            return response()->json([
                'message'=>'No tienes pagos pendientes.',
                'bandera_pago'=>0,
                'usuario_id'=>$usuario->id,
            ], 200);
        }

        $cotizacion = $cotizaciones[0];

        $remitente = \App\Remitente::where("cotizacion_id", $cotizacion->id)->first();
        if(count($remitente)==0){
            return response()->json([
                'message'=>'No tienes pagos pendientes..',
                'bandera_pago'=>0,
                'usuario_id'=>$usuario->id,
            ], 200);
        }

        $destino = \App\Destino::where("cotizacion_id", $cotizacion->id)->first();
        if(count($destino)==0){
            return response()->json([
                'message'=>'No tienes pagos pendientes...',
                'bandera_pago'=>0,
                'usuario_id'=>$usuario->id,
            ], 200);
        }

        $paquete = \App\Paquete::where("cotizacion_id", $cotizacion->id)->first();
        if(count($paquete)==0){
            return response()->json([
                'message'=>'No tienes pagos pendientes....',
                'bandera_pago'=>0,
                'usuario_id'=>$usuario->id,
            ], 200);
        }

        $servSel = $cotizacion->servicios[0];

        $imagen = null;
        if ($servSel->proveedor == 'Estafeta') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/ESTAFETA.png';
        }else if ($servSel->proveedor == 'RedPack') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/REDPACK.png';
        }else if ($servSel->proveedor == '99Minutos') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/99MINUTOS.png';
        }else if ($servSel->proveedor == 'AmPm') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/AMPM.jpg';
        }else if ($servSel->proveedor == 'PaqueteExpress') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/PAQUETE.png';
        }else if ($servSel->proveedor == 'FedEx') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/FEDEX.png';
        }else if ($servSel->proveedor == 'JTExpress') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/EXPRESS.png';
        }else if ($servSel->proveedor == 'DHL') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/DHL.png';
        }else if ($servSel->proveedor == 'TresGuerras') {
            $imagen = 
                'https://api.bennuu.mx/images/proveedores/TRESGUERRAS.png';
        }

        $resumenPago = (object) [
            'proveedor' => $servSel->proveedor,
            'imagen' => $imagen,
            'servicio_tipo_aux' => $servSel->servicio_tipo_aux,
            'detalle' => $servSel->detalle,
            'total' => $servSel->total,

            'tipo' => $paquete->tipo,
            'alto' => $paquete->alto,
            'ancho' => $paquete->ancho,
            'largo' => $paquete->largo,
            'peso' => $paquete->peso,

            'nombreR' => $remitente->nombre.' '.$remitente->apellido,
            'empresaR' => $remitente->empresa,
            'telefonoR' => $remitente->telefono,
            'direccionR' => $remitente->calle.' '.$remitente->num_exterior.' '.$remitente->num_interior,
            'cpR' => $remitente->cp,
            'coloniaR' => $remitente->colonia,
            'estadoR' => $remitente->estado,

            'nombreD' => $destino->nombre,
            'empresaD' => $destino->empresa,
            'telefonoD' => $destino->telefono,
            'direccionD' => $destino->calle.' '.$destino->num_exterior.' '.$destino->num_interior,
            'cpD' => $destino->cp,
            'coloniaD' => $destino->colonia,
            'estadoD' => $destino->estado,

        ];
        
        return response()->json([
            'message'=>'Tienes un pago pendiente.',
            'bandera_pago'=>1,
            'cotizacion_id'=>$cotizacion->id,
            'servSel'=>$servSel,
            'resumenPago'=>$resumenPago,
            'usuario_id'=>$usuario->id,
        ], 200);

    }

    public function emailGuiaPendiente($guia_id)
    {       

        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.bennuu.mx', 465, 'ssl');
        $transport->setUsername('hola@bennuu.mx');
        $transport->setPassword('{gU_$HU$gx+n');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Guía Pendiente';

        $correo = 'hola@bennuu.mx';
        //$correo = 'ramirez.fred@hotmail.com';

        $data = array(
            'guia_id' => $guia_id,
        );

        //Enviamos el correo 
        Mail::send('emails.guia_pendiente', $data, function($msj) use ($correo,$subject){
            $msj->from('hola@bennuu.mx', 'Bennuu');
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }

    public function storeGuiaPrepagada(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable

        //set_time_limit(500);

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'paquete_id'=>'required|integer',
            //'flag_recoleccion'=>'required|integer',

            'O_cp'=>'required|string|min:5|max:5',
            'O_alias'=>'required|string|max:255',
            'O_calle'=>'required|string|min:2|max:24',
            'O_colonia'=>'required|string|min:2|max:25',
            'O_referencia'=>'required|string|max:25',
            'O_num_interior'=>'string|min:2|max:5',
            'O_num_exterior'=>'required|string|min:2|max:5',
            'O_ciudad'=>'required|string|min:2|max:30',
            'O_estado'=>'required|string|min:2|max:30',
            'O_estado_code'=>'required|string|min:2|max:30',
            'O_empresa'=>'string|min:2|max:28',
            'O_nombre'=>'required|string|min:2|max:14',
            'O_apellido'=>'required|string|min:2|max:14',
            'O_email'=>'required|email|string|max:255',
            'O_telefono'=>'required|numeric|digits:10',
            'O_rfc'=>'required|string|min:13|max:13',
            //'O_cotizacion_id'=>'required|integer',
            'O_guardar'=>'required|boolean',

            'D_cp'=>'required|string|min:5|max:5',
            'D_alias'=>'required|string|max:255',
            'D_calle'=>'required|string|min:2|max:24',
            'D_colonia'=>'required|string|min:2|max:25',
            'D_referencia'=>'required|string|max:25',
            'D_num_interior'=>'string|min:2|max:5',
            'D_num_exterior'=>'required|string|min:2|max:5',
            'D_ciudad'=>'required|string|min:2|max:30',
            'D_estado'=>'required|string|min:2|max:30',
            'D_estado_code'=>'required|string|min:2|max:30',
            'D_empresa'=>'string|min:2|max:28',
            'D_nombre'=>'required|string|min:2|max:14',
            'D_apellido'=>'required|string|min:2|max:14',
            'D_email'=>'required|email|string|max:255',
            'D_telefono'=>'required|numeric|digits:10',
            'D_rfc'=>'required|string|min:13|max:13',
            //'D_cotizacion_id'=>'required|integer',
            'D_guardar'=>'required|boolean',

            'P_descripcion'=>'required|string|min:3|max:25',

        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $pakPrepagado = \App\PaquetePrepagado::find($request->input('paquete_id'));
        if(count($pakPrepagado)==0){
            return response()->json(['error'=>'Paquete prepagado no encontrado'], 500);
        }

        if($pakPrepagado->count_generadas >= $pakPrepagado->count_asignadas){
            return response()->json(['error'=>'Ya has generado el total de las guías asignadas.'], 500);
        }

        //Actualizar descricion
        $pakPrepagado->descripcion = $request->input('P_descripcion');

        //Cotizar
        $proveedores = [];

        $resultadosTK = [];
     
        if($pakPrepagado->api == 5){

            $responseTK = $this->_cotizarTK(
                $request->input('O_cp'),

                $request->input('D_cp'),

                $pakPrepagado->tipo,
                $pakPrepagado->descripcion,
                $pakPrepagado->largo,
                $pakPrepagado->alto,
                $pakPrepagado->ancho,
                $pakPrepagado->peso_masa
                
            );

            if ($responseTK['status'] == 200) {

                $tarifas = [];
                foreach ($responseTK['teiker'] as $key => $value) {
                    if (is_numeric($key)) {
                        $tarifas[] = $value;
                    }
                }

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;

                    $proveedor_nom = null;

                    $flag_validado = false;

                    $imagen = strtolower($proveedor->imagen);
                    $Cobertura = strtolower($proveedor->Cobertura);

                    if(strstr($imagen, 'fedex')){
                        $proveedor_nom = 'FedEx';
                        if(
                            strstr($Cobertura, 'terrestre') ||
                            strstr($Cobertura, 'normal')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') ||
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'dhl')){
                        $proveedor_nom = 'DHL';
                        if(strstr($Cobertura, 'domestic')){
                            $servicio_tipo_aux = 'especial';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'redpack')){
                        $proveedor_nom = 'RedPack';
                        if(
                            strstr($Cobertura, 'terrestre') ||
                            strstr($Cobertura, 'normal')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'pe.png') ){
                        $proveedor_nom = 'PaqueteExpress';
                        if(
                            $proveedor->Cobertura == 'Paquetexpress Terrestre Sin Recolección' ||
                            $proveedor->Cobertura == 'Paquetexpress Carga Consolidada sin Recolección'
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            $proveedor->Cobertura == 'Paquetexpress Terrestre' ||
                            $proveedor->Cobertura == 'Paquetexpress Carga Consolidada' 
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'jt.png')){
                        $proveedor_nom = 'JTExpress';
                        if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') ||
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'estafeta')){
                        $proveedor_nom = 'Estafeta';
                        if(
                            strstr($Cobertura, 'terrestre') || 
    
                            strstr($Cobertura, 'estafeta carga consolidada') || 
                            strstr($Cobertura, 'ltl')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'express') || 
                            strstr($Cobertura, 'siguiente')
                        ){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, 'tresguerras')){
                        $proveedor_nom = 'TresGuerras';
                        if( 
                            strstr($Cobertura, 'tresguerras terrestre') || 
                            strstr($Cobertura, 'tresguerras paquetería') || 
    
                            strstr($Cobertura, 'tresguerras carga consolidada') || 
                            strstr($Cobertura, 'tresguerras ltl')
                        ){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(
                            strstr($Cobertura, 'aut paq') || 
    
                            strstr($Cobertura, 'tresguerras aut ltl'
                        )){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }else if(strstr($imagen, '99minutos.png')){
                        $proveedor_nom = '99Minutos';
                        if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }
                    }
                    if($flag_validado){
                        $resul = (object) [
                            'api' => 5,
                            'api_proveedor' => 'Teiker',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->Cobertura,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => intval($proveedor->Precio),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->Dias,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => json_encode($proveedor),
                            'api_6' => null,
                            'api_7' => null,
                            'api_8' => null,

                        ];

                        array_push($resultadosTK,$resul);
                    }
                }
      
            }
            //pruebas
            /*else{
                return $responseTK;
            }*/

            $proveedores = $resultadosTK;

        }

        $resultadosCM = [];

        if($pakPrepagado->api == 7){

            $responseCM = $this->_cotizarCM(

                $request->input('O_cp'),
                $request->input('O_colonia'),
                $request->input('O_estado'),
    
                $request->input('D_cp'),
                $request->input('D_colonia'),
                $request->input('D_estado'),
    
                $pakPrepagado->tipo,
                $pakPrepagado->peso, //peso a cotizar
                $pakPrepagado->largo,
                $pakPrepagado->ancho,
                $pakPrepagado->alto
    
            );
    
            if ($responseCM['status'] == 200) {
    
                $tarifas = $responseCM['cargomart']->body->response->data->quotations;
    
                for ($i=0; $i < count($tarifas); $i++) { 
    
                    $proveedor = $tarifas[$i];
    
                    $resul = (object) [
                        'api' => 7,
                        'api_proveedor' => 'CargoMart',
                        'proveedor' => "PaqueteExpress",
                        'servicio_tipo' => $proveedor->serviceName,
                        'servicio_tipo_aux' => $proveedor->serviceName,
                        'precio' => ceil($proveedor->amount->totalAmnt),
                        'comision' => null,
                        'total' => null,
                        'detalle' => $proveedor->serviceInfoDescr,
                        'api_1' => null,
                        'api_2' => null,
                        'api_3' => null,
                        'api_4' => null,
                        'api_5' => null,
                        'api_6' => null,
                        'api_7' => json_encode($proveedor),
                        'api_8' => null,
                    ];
    
                    array_push($resultadosCM,$resul);
                    
                }
            }
            //pruebas
            //else{
            //    return $responseCM;
            //}

            $proveedores = $resultadosCM;

        }

        $resultadosMan = [];

        if($pakPrepagado->api == 8){
            $proveedoresMan = [
                [
                    'Estafeta',
                    'Estafeta',
                ],
                [
                    'FEDEX',
                    'FedEx',
                ],
                [
                    'DHL',
                    'DHL',
                ],
            ];
    
            $responseMan = $this->_cotizarManRender(
                $request->input('O_cp'),
                $request->input('D_cp'),
                $pakPrepagado->alto,
                $pakPrepagado->largo,
                $pakPrepagado->ancho,
                $pakPrepagado->peso_masa
                
            );
    
            if ($responseMan['status'] == 200) {
    
                $tarifas = $responseMan['manuable']->data;
    
                for ($i=0; $i < count($tarifas); $i++) { 
    
                    $proveedor = $tarifas[$i];
    
                    $servicio_tipo_aux = null;
                    if($proveedor->service == "standard"){
                        $servicio_tipo_aux = "estandar";
                    }else if($proveedor->service == "express"){
                        $servicio_tipo_aux = "express";
                    }
    
                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresMan); $j++) { 
                        if($proveedor->carrier == $proveedoresMan[$j][0]){
                            $proveedor_nom = $proveedoresMan[$j][1];
                        }
                    }
    
                    if($servicio_tipo_aux && $proveedor_nom){
    
                        $resul = (object) [
                            'api' => 8,
                            'api_proveedor' => 'Manuable',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->service,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->total_amount),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->shipping_type,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => null,
                            'api_6' => null,
                            'api_7' => null,
                            'api_8' => json_encode($proveedor),
                        ];
    
                        
                        array_push($resultadosMan,$resul);
                         
                    
                    }
                    
                }
                
            }
            //pruebas
            // else{
            //     return response()->json([
            //         'error'=>$responseMan['error'],
            //         'responseMan'=>$responseMan
            //     ], 500);
            // }

            $proveedores = $resultadosMan;
        }

        $resultadosP2G = [];

        if($pakPrepagado->api == 4){

            $proveedoresP2G = [
                [
                    'ESTAFETA',
                    'Estafeta',
                ],
                [
                    'MINUTOS99',
                    '99Minutos',
                ],
                [
                    'PAQUETEXPRESS',
                    'PaqueteExpress',
                ],
                [
                    'FEDEX',
                    'FedEx',
                ],
                [
                    'DHL',
                    'DHL',
                ],
                [
                    'TRESGUERRAS',
                    'TresGuerras',
                ]
            ];

            $responseP2G = $this->_cotizarP2G(

                $request->input('O_cp'),

                $request->input('D_cp'),

                $request->input('D_colonia'),

                $pakPrepagado->peso_masa,
                $pakPrepagado->alto,
                $pakPrepagado->ancho,
                $pakPrepagado->largo,
                $pakPrepagado->tipo
                
            );

            if ($responseP2G['status'] == 200) {

                $tarifas = $responseP2G['pak2go'];

                for ($i=0; $i < count($tarifas); $i++) { 

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;

                    $service_level_name = strtolower($proveedor->service_level_name);
                    $service_level_code = strtolower($proveedor->service_level_code);

                    if(
                        strstr($service_level_name, 'standard') ||
                        strstr($service_level_code, 'standard') ||
                        strstr($service_level_name, 'tarima') ||
                        strstr($service_level_code, 'tarima') 
                    ){
                        if(strstr($service_level_name, 'especial')){
                            $servicio_tipo_aux = "especial";
                        }else{
                            $servicio_tipo_aux = "estandar";
                        }
                    }else if(
                        strstr($service_level_name, 'express') ||
                        strstr($service_level_code, 'express')
                    ){
                        $servicio_tipo_aux = "express";
                    }else if($proveedor->provider == "MINUTOS99"){
                        $servicio_tipo_aux = "estandar";
                    }

                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresP2G); $j++) { 
                        if($proveedor->provider == $proveedoresP2G[$j][0]){
                            $proveedor_nom = $proveedoresP2G[$j][1];
                        }
                    }

                    if($servicio_tipo_aux && $proveedor_nom){

                        $resul = (object) [
                            'api' => 4,
                            'api_proveedor' => 'Pak2Go',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => substr($proveedor->service_level_code, 0, -3),
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->total_pricing),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->service_level_code,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => json_encode($proveedor),
                            'api_5' => null,
                            'api_6' => null,
                            'api_7' => null,
                            'api_8' => null,
                        ];

                        array_push($resultadosP2G,$resul);

                    }
                    
                }

                
            }

            $proveedores = $resultadosP2G;

        }

        //verificar si esta disponible el servicio
        $servicio = null;
        if($pakPrepagado->api == 4){
            for ($i=0; $i < count($proveedores); $i++) { 
                if(
                    $proveedores[$i]->servicio_tipo == $pakPrepagado->servicio_tipo &&
                    $proveedores[$i]->proveedor == $pakPrepagado->proveedor &&
                    $proveedores[$i]->servicio_tipo_aux == $pakPrepagado->servicio_tipo_aux
                ){
                    $servicio = $proveedores[$i];
                }
            }
        }else{
            for ($i=0; $i < count($proveedores); $i++) { 
                if(
                    $proveedores[$i]->proveedor == $pakPrepagado->proveedor &&
                    $proveedores[$i]->servicio_tipo_aux == $pakPrepagado->servicio_tipo_aux
                ){
                    $servicio = $proveedores[$i];
                }
            }
        }
        
        
        if(!$servicio){
            return response()->json([
                'error'=>'Servicio no disponible para sus códigos postales.',
                'proveedores'=>$proveedores,
                'pakPrepagado'=>$pakPrepagado,
            ], 500);
        }

        $padre_id = null;
        //Cargar el id del padre
        if($usuario->padre_id){
            $padre_id = $usuario->padre_id;
        }else{
            $padre_id = $usuario->id;
        }

        if($remitente=\App\Remitente::create([
            'cp'=>$request->input('O_cp'),
            'alias'=>$request->input('O_alias'),
            'calle'=>$request->input('O_calle'),
            'colonia'=>$request->input('O_colonia'),
            'referencia'=>$request->input('O_referencia'),
            'num_interior'=>$request->input('O_num_interior'),
            'num_exterior'=>$request->input('O_num_exterior'),
            'ciudad'=>$request->input('O_ciudad'),
            'estado'=>$request->input('O_estado'),
            'estado_code'=>$request->input('O_estado_code'),
            'empresa'=>$request->input('O_empresa'),
            'nombre'=>$request->input('O_nombre'),
            'apellido'=>$request->input('O_apellido'),
            'email'=>$request->input('O_email'),
            'telefono'=>$request->input('O_telefono'),
            'rfc'=>$request->input('O_rfc'),
            //'cotizacion_id'=>$request->input('O_cotizacion_id'),
            'usuario_id'=>$usuario->id,
            'address_from_me'=>null
        ])){

            if ($request->input('O_guardar')) {
                $newUserRemitente=\App\UserRemitente::create([
                    'cp'=>$request->input('O_cp'),
                    'alias'=>$request->input('O_alias'),
                    'calle'=>$request->input('O_calle'),
                    'colonia'=>$request->input('O_colonia'),
                    'referencia'=>$request->input('O_referencia'),
                    'num_interior'=>$request->input('O_num_interior'),
                    'num_exterior'=>$request->input('O_num_exterior'),
                    'ciudad'=>$request->input('O_ciudad'),
                    'estado'=>$request->input('O_estado'),
                    'estado_code'=>$request->input('O_estado_code'),
                    'empresa'=>$request->input('O_empresa'),
                    'nombre'=>$request->input('O_nombre'),
                    'apellido'=>$request->input('O_apellido'),
                    'email'=>$request->input('O_email'),
                    'telefono'=>$request->input('O_telefono'),
                    'rfc'=>$request->input('O_rfc'),
                    //'usuario_id'=>$usuario->id,
                    'usuario_id'=>$padre_id,
                ]);
            }else if($request->input('O_actualizar')){
                $userRemitente = \App\UserRemitente::find($request->input('O_id'));
                if(count($userRemitente)!=0){
                    $userRemitente->cp = $request->input('O_cp');
                    $userRemitente->alias = $request->input('O_alias');
                    $userRemitente->calle = $request->input('O_calle');
                    $userRemitente->colonia = $request->input('O_colonia');
                    $userRemitente->referencia = $request->input('O_referencia');
                    $userRemitente->num_interior = $request->input('O_num_interior');
                    $userRemitente->num_exterior = $request->input('O_num_exterior');
                    $userRemitente->ciudad = $request->input('O_ciudad');
                    $userRemitente->estado = $request->input('O_estado');
                    $userRemitente->estado_code = $request->input('O_estado_code');
                    $userRemitente->empresa = $request->input('O_empresa');
                    $userRemitente->nombre = $request->input('O_nombre');
                    $userRemitente->apellido = $request->input('O_apellido');
                    $userRemitente->email = $request->input('O_email');
                    $userRemitente->telefono = $request->input('O_telefono');
                    $userRemitente->rfc = $request->input('O_rfc');
                    $userRemitente->save();
                }
            }

            
        }else{
            return response()->json(['error'=>'Error al crear el remitente.'], 500);
        }

        if($destino=\App\Destino::create([
            'cp'=>$request->input('D_cp'),
            'alias'=>$request->input('D_alias'),
            'calle'=>$request->input('D_calle'),
            'colonia'=>$request->input('D_colonia'),
            'referencia'=>$request->input('D_referencia'),
            'num_interior'=>$request->input('D_num_interior'),
            'num_exterior'=>$request->input('D_num_exterior'),
            'ciudad'=>$request->input('D_ciudad'),
            'estado'=>$request->input('D_estado'),
            'estado_code'=>$request->input('D_estado_code'),
            'empresa'=>$request->input('D_empresa'),
            'nombre'=>$request->input('D_nombre'),
            'apellido'=>$request->input('D_apellido'),
            'email'=>$request->input('D_email'),
            'telefono'=>$request->input('D_telefono'),
            'rfc'=>$request->input('D_rfc'),
            //'cotizacion_id'=>$request->input('D_cotizacion_id'),
            'usuario_id'=>$usuario->id,
            'address_to_me'=>null
        ])){

            if ($request->input('D_guardar')) {
                //$newUserDestino=\App\UserDestino::create([
                $newUserDestino=\App\UserRemitente::create([
                    'cp'=>$request->input('D_cp'),
                    'alias'=>$request->input('D_alias'),
                    'calle'=>$request->input('D_calle'),
                    'colonia'=>$request->input('D_colonia'),
                    'referencia'=>$request->input('D_referencia'),
                    'num_interior'=>$request->input('D_num_interior'),
                    'num_exterior'=>$request->input('D_num_exterior'),
                    'ciudad'=>$request->input('D_ciudad'),
                    'estado'=>$request->input('D_estado'),
                    'estado_code'=>$request->input('D_estado_code'),
                    'empresa'=>$request->input('D_empresa'),
                    'nombre'=>$request->input('D_nombre'),
                    'apellido'=>$request->input('D_apellido'),
                    'email'=>$request->input('D_email'),
                    'telefono'=>$request->input('D_telefono'),
                    'rfc'=>$request->input('D_rfc'),
                    //'usuario_id'=>$usuario->id,
                    'usuario_id'=>$padre_id,
                ]);
            }else if($request->input('D_actualizar')){
                //$userDestino = \App\UserDestino::find($request->input('id'));
                $userDestino = \App\UserRemitente::find($request->input('D_id'));
                if(count($userDestino)!=0){
                    $userDestino->cp = $request->input('D_cp');
                    $userDestino->alias = $request->input('D_alias');
                    $userDestino->calle = $request->input('D_calle');
                    $userDestino->colonia = $request->input('D_colonia');
                    $userDestino->referencia = $request->input('D_referencia');
                    $userDestino->num_interior = $request->input('D_num_interior');
                    $userDestino->num_exterior = $request->input('D_num_exterior');
                    $userDestino->ciudad = $request->input('D_ciudad');
                    $userDestino->estado = $request->input('D_estado');
                    $userDestino->estado_code = $request->input('D_estado_code');
                    $userDestino->empresa = $request->input('D_empresa');
                    $userDestino->nombre = $request->input('D_nombre');
                    $userDestino->apellido = $request->input('D_apellido');
                    $userDestino->email = $request->input('D_email');
                    $userDestino->telefono = $request->input('D_telefono');
                    $userDestino->rfc = $request->input('D_rfc');
                    $userDestino->save();
                }
            }

            
        }else{
            return response()->json(['error'=>'Error al crear el destino.'], 500);
        }

        $paquete=\App\Paquete::create([
            'alias'=>$pakPrepagado->alias,
            'tipo'=>$pakPrepagado->tipo,
            'alto'=>$pakPrepagado->alto,
            'ancho'=>$pakPrepagado->ancho,
            'largo'=>$pakPrepagado->largo,
            'peso'=>$pakPrepagado->peso,
            'peso_masa'=>$pakPrepagado->peso_masa,
            'peso_vol'=>$pakPrepagado->peso_vol,
            'descripcion'=>$pakPrepagado->descripcion,
            'cantidad'=>$pakPrepagado->cantidad,
            'valor_mercancia'=>$pakPrepagado->valor_mercancia,
            'claveProdServ'=>$pakPrepagado->claveProdServ,
            'descripcion_producto'=>$pakPrepagado->descripcion_producto,
            'clave_unidad'=>$pakPrepagado->clave_unidad,
            'nombre_unidad'=>$pakPrepagado->nombre_unidad,
            'cotizacion_id'=>null,
            'usuario_id'=>$usuario->id,
            'quote_shipment_id_me'=>null,
            'recoleccion'=>$request->input('flag_recoleccion'),
        ]);

        //Crear guia en pendiente
        $newObj=\App\Guia::create([
            'guia'=>null,
            'estado'=>0, //pendiente
            'api'=>$servicio->api,
            'api_proveedor'=>$servicio->api_proveedor,
            'proveedor'=>$servicio->proveedor,
            'servicio_tipo'=>$servicio->servicio_tipo,
            'servicio_tipo_aux'=>$servicio->servicio_tipo_aux,
            'precio'=>$servicio->precio,
            'comision'=>0,
            'total'=>$pakPrepagado->precio,
            'detalle'=>$servicio->detalle,
            'api_1'=>$servicio->api_1,
            'api_2'=>$servicio->api_2,
            'api_3'=>$servicio->api_3,
            'api_4'=>$servicio->api_4,
            'api_5'=>$servicio->api_5,
            'api_6'=>$servicio->api_6,
            'api_7'=>$servicio->api_7,
            'api_8'=>$servicio->api_8,
            'usuario_id'=>$usuario->id,
            'remitente_id'=>$remitente->id,
            'destino_id'=>$destino->id,
            'paquete_id'=>$paquete->id,
            'pdf'=>null,
            'purchase_id_me'=>null,
            'purchase_status_me'=>null,
            'estado_pago'=>'Aprobado',
            'api_tipo_pago'=>'Prepagado',
            'conekta_id'=>null,
            'bandera_reembolso'=>null,
            'shipping_id'=>null,
            'tipo'=>2,
            'paquete_prepagado_id'=>$pakPrepagado->id,
        ]);

        //Aumentar el contador de guias prepagadas generadas
        $pakPrepagado->count_generadas = $pakPrepagado->count_generadas + 1;
        $pakPrepagado->save();

        //pruebas
        // return response()->json([
        //     'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
        // ], 500);

        if ($servicio->api == 5) {
            //Comprar con Teiker

            $servicio->api_5 = json_decode($servicio->api_5);

            $responseTK = $this->_ordenarTK(

                $servicio->api_5->TipoTarifa,

                $remitente->nombre.' '.$remitente->apellido,
                $remitente->empresa,
                $remitente->telefono,
                $remitente->estado_code,
                $remitente->ciudad,
                $remitente->colonia,
                $remitente->cp,
                $remitente->calle,
                $remitente->num_interior,
                $remitente->num_exterior,
                $remitente->referencia,

                $destino->nombre.' '.$destino->apellido,
                $destino->empresa,
                $destino->telefono,
                $destino->estado_code,
                $destino->ciudad,
                $destino->colonia,
                $destino->cp,
                $destino->calle,
                $destino->num_interior,
                $destino->num_exterior,
                $destino->referencia,

                $paquete->tipo,
                $paquete->descripcion,
                $paquete->largo,
                $paquete->alto,
                $paquete->ancho,
                $paquete->peso,
                $paquete->recoleccion
            );

            if ($responseTK['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseTK['teiker']->IdEnvio;
                $newObj->estado = 1; //creada 
                $newObj->pdf = $responseTK['teiker']->PDF;
                $newObj->save();

                $newObj->api_5 = $servicio->api_5;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                file_put_contents('log_guias.txt', print_r($responseTK, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseTK'=>$responseTK
                ], 500);
            }
        }

        if ($servicio->api == 7) {
            //Comprar con CargoMart

            $servicio->api_7 = json_decode($servicio->api_7);

            $responseCM = $this->_ordenarCM(

                $servicio->api_7->id,

                $remitente->nombre.' '.$remitente->apellido,
                $remitente->empresa,
                $remitente->telefono,
                $remitente->estado_code,
                $remitente->ciudad,
                $remitente->colonia,
                $remitente->cp,
                $remitente->calle,
                $remitente->num_interior,
                $remitente->num_exterior,
                $remitente->referencia,

                $destino->nombre.' '.$destino->apellido,
                $destino->empresa,
                $destino->telefono,
                $destino->estado_code,
                $destino->ciudad,
                $destino->colonia,
                $destino->cp,
                $destino->calle,
                $destino->num_interior,
                $destino->num_exterior,
                $destino->referencia,

                $paquete->tipo,
                $paquete->descripcion, //$paquete->descripcion_producto
                $paquete->largo,
                $paquete->alto,
                $paquete->ancho,
                $paquete->peso,
                $paquete->claveProdServ,
                $paquete->valor_mercancia
            );

            if ($responseCM['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseCM['cargomart']->body->response->data->guiaNo;
                //$newObj->guia = $responseCM['cargomart']->body->response->data->data;
                $newObj->estado = 1; //creada 
                //$newObj->pdf = null;
                $newObj->save();

                $newObj->api_7 = $servicio->api_7;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                file_put_contents('log_guias.txt', print_r($responseCM, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseCM'=>$responseCM
                ], 500);
            }
        }

        if ($servicio->api == 8) {
            //Comprar con Manuable

            $servicio->api_8 = json_decode($servicio->api_8);

            $responseMan = $this->_ordenarManRender(
            
                $remitente->nombre.' '.$remitente->apellido,
                $remitente->calle,
                $remitente->colonia,
                $remitente->num_exterior,
                $remitente->ciudad,
                $remitente->estado,
                $remitente->telefono,
                $remitente->referencia,
                
                $destino->nombre.' '.$destino->apellido,
                $destino->calle,
                $destino->colonia,
                $destino->num_exterior,
                $destino->ciudad,
                $destino->estado,
                $destino->telefono,
                $destino->referencia,
    
                $paquete->valor_mercancia,
                $paquete->descripcion, //$paquete->descripcion_producto
    
                $servicio->api_8->uuid
            );

            file_put_contents('log_guias.txt', print_r($responseMan, true), FILE_APPEND);

            if ($responseMan['status'] == 200) {

                //Pasar guia a creada
                $newObj->guia = $responseMan['manuable']->data->tracking_number;
                $newObj->estado = 1; //creada 
                $newObj->pdf = $responseMan['manuable']->data->label_url;
                $newObj->save();

                $newObj->api_8 = $servicio->api_8;
                $newObj->usuario_id = null;
                $newObj->estado = 'Creada';

                return response()->json([
                    'message'=>'Guía creada.',
                    //'guia'=>$newObj,
                    'guia'=>$newObj->guia,
                ], 200);

            }else{

                //file_put_contents('log_guias.txt', print_r($responseMan, true), FILE_APPEND);

                try {
                    $this->emailGuiaPendiente($newObj->id); 
                } catch (Exception $e) {
                    
                }

                return response()->json([
                    'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                    'responseMan'=>$responseMan
                ], 500);
            }
        }

        if ($servicio->api == 4) {
            //Comprar con Pak2Go

            $servicio->api_4 = json_decode($servicio->api_4);

            $responseP2G = $this->_envioP2G(

                $remitente->estado,
                $remitente->ciudad,
                $remitente->nombre.' '.$remitente->apellido,
                $remitente->cp,
                $remitente->calle.' '.$remitente->num_exterior, //address1
                $remitente->empresa,
                $remitente->colonia, //address2
                $remitente->telefono,
                $remitente->rfc,

                $paquete->peso_masa,
                $paquete->alto,
                $paquete->ancho,
                $paquete->largo,
                $paquete->descripcion, //$paquete->descripcion_producto
                $paquete->claveProdServ,
                $paquete->tipo,
                
                $destino->estado,
                $destino->ciudad,
                $destino->nombre.' '.$destino->apellido,
                $destino->cp,
                $destino->calle.' '.$destino->num_exterior, //address1
                $destino->empresa,
                $destino->colonia, //address2
                $destino->telefono,
                $destino->rfc,
                $destino->referencia
    
            );

            file_put_contents('log_guias.txt', print_r($responseP2G, true), FILE_APPEND);

            if ($responseP2G['status'] == 200) {

                $response = $responseP2G['pak2go'];

                $envioSeleccionado = null;

                if(property_exists($response, 'included') && is_array($response->included)){

                    for ($i=0; $i < count($response->included); $i++) { 
                        if(
                            $response->included[$i]->type == "rates" && 
                            // $response->included[$i]->attributes->service_level_name == $servicio->api_4->service_level_name &&
                            substr($response->included[$i]->attributes->service_level_code, 0, -3) == substr($servicio->api_4->service_level_code, 0, -3) 
                        ){
                            $envioSeleccionado = $response->included[$i];
                            break;
                        }
                    }

                }

                if($envioSeleccionado){

                    $response2P2G = $this->_ordenarP2G(

                        $envioSeleccionado->id
            
                    );

                    file_put_contents('log_guias.txt', print_r($response2P2G, true), FILE_APPEND);

                    if ($response2P2G['status'] == 200 && $response2P2G['pak2go']->data->attributes->status != "ERROR") {

                        //Pasar guia a creada
                        $newObj->guia = $response2P2G['pak2go']->data->attributes->tracking_number;
                        $newObj->estado = 1; //creada 
                        $newObj->pdf = $response2P2G['pak2go']->data->attributes->label_url;
                        $newObj->save();

                        $newObj->api_4 = $servicio->api_4;
                        $newObj->usuario_id = null;
                        $newObj->estado = 'Creada';

                        return response()->json([
                            'message'=>'Guía creada.',
                            //'guia'=>$newObj,
                            'guia'=>$newObj->guia,
                        ], 200);

                    }

                    try {
                        $this->emailGuiaPendiente($newObj->id); 
                    } catch (Exception $e) {
                        
                    }

                    return response()->json([
                        'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                        'response2P2G'=>$response2P2G
                    ], 500);

                }


            }

            try {
                $this->emailGuiaPendiente($newObj->id); 
            } catch (Exception $e) {
                
            }

            return response()->json([
                'error'=>'Por el momento no hemos podido generar tu guía. Háblanos por WhatsApp.',
                'responseP2G'=>$responseP2G
            ], 500);
        }

        
    }

}
