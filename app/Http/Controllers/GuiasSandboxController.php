<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\ApiEnvioExpressTrait;
use App\Http\Traits\ApiEnviosPerrosTrait;
use App\Http\Traits\ApiMiEnvioTrait;
use App\Http\Traits\ConfigGuiasTrait;

date_default_timezone_set('America/Mexico_City');

class GuiasSandboxController extends Controller
{

    use UtilitiesTrait;
    use ApiEnvioExpressTrait;
    use ApiEnviosPerrosTrait;
    use ApiMiEnvioTrait;
    use ConfigGuiasTrait;



    public function cotizar(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Api_1 = Envios Perros
        //Api_2 = Mi Envio
        //Api_3 = Envios Express

        set_time_limit(500);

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

        //Eliminar servicios preoviamente consultados
        DB::table('servicios')
                ->where('cotizacion_id', $request->input('cotizacion_id'))
                ->delete();

        $serviciosSandbox = \App\ServicioSandbox::all();

        for ($i=0; $i < count($serviciosSandbox); $i++) { 
            $newObj=\App\Servicio::create([
                'api'=>$serviciosSandbox[$i]->api,
                'api_proveedor'=>$serviciosSandbox[$i]->api_proveedor,
                'proveedor'=>$serviciosSandbox[$i]->proveedor,
                'servicio_tipo'=>$serviciosSandbox[$i]->servicio_tipo,
                'servicio_tipo_aux'=>$serviciosSandbox[$i]->servicio_tipo_aux,
                'precio'=>$serviciosSandbox[$i]->precio,
                'comision'=>$serviciosSandbox[$i]->comision,
                'total'=>$serviciosSandbox[$i]->total,
                'detalle'=>$serviciosSandbox[$i]->detalle,
                'api_1'=>$serviciosSandbox[$i]->api_1,
                'api_2'=>$serviciosSandbox[$i]->api_2,
                'api_3'=>$serviciosSandbox[$i]->api_3,
                'cotizacion_id'=>$request->input('cotizacion_id'),
                'usuario_id'=>$usuario->id
            ]);
        }

        $proveedoresBaseDatos = \App\Servicio::
            where("cotizacion_id", $request->input('cotizacion_id'))->get();

        for ($i=0; $i < count($proveedoresBaseDatos); $i++) { 
            if ($proveedoresBaseDatos[$i]->api_1) {
                $proveedoresBaseDatos[$i]->api_1 = json_decode($proveedoresBaseDatos[$i]->api_1);
            }
            if ($proveedoresBaseDatos[$i]->api_2) {
                $proveedoresBaseDatos[$i]->api_2 = json_decode($proveedoresBaseDatos[$i]->api_2);
            }
            if ($proveedoresBaseDatos[$i]->api_3) {
                $proveedoresBaseDatos[$i]->api_3 = json_decode($proveedoresBaseDatos[$i]->api_3);
            }

            $proveedoresBaseDatos[$i]->cotizacion_id = $request->input('cotizacion_id');
            $proveedoresBaseDatos[$i]->usuario_id = null;

            if ($proveedoresBaseDatos[$i]->proveedor == 'Estafeta') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/ESTAFETA.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'RedPack') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/REDPACK.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == '99Minutos') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/99MINUTOS.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'AmPm') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/AMPM.jpg';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'PaqueteExpress') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/PAQUETE.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'FedEx') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/FEDEX.png';
            }else if ($proveedoresBaseDatos[$i]->proveedor == 'JTExpress') {
                $proveedoresBaseDatos[$i]->imagen = 
                    'https://api.internow.com.mx/images/proveedores/EXPRESS.png';
            }
        }

        $count_resultados = count($proveedoresBaseDatos);

        return response()->json([
            'message'=>$count_resultados.' servicios disponibles.',
            'servicios'=>$proveedoresBaseDatos,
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

        if ($servicio->estado_pago == 'Aprobado_sandbox' && $servicio->api_tipo_pago == 'Saldo_sandbox') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante Saldo_sandbox de su monedero.'], 500);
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

        /*if ($servicio->total > $usuario->saldo) {
            return response()->json(['error'=>'Saldo insuficiente'], 500);
        }

        $usuario->saldo = $usuario->saldo - $servicio->total;
        $usuario->save();*/

        $servicio->estado_pago = 'Aprobado_sandbox';
        $servicio->api_tipo_pago = 'Saldo_sandbox';
        $servicio->save();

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

        //Api_1 = Envios Perros
        //Api_2 = Mi Envio
        //Api_3 = Envios Express

        set_time_limit(500);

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

        if($servicio->estado_pago != 'Aprobado_sandbox'){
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
        $newObj=\App\GuiaSandbox::create([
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
        ]);

        $cotizacion->estado = 5;
        $cotizacion->save();

        $base64_pdf =
            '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';

        // Para cuando deseas que la cadena este compuesta por letras y numeros
        $salt = '1234567890';

        $rand = '';
        $i = 0;
        $length = 20;

        while ($i < $length) {
            //Loop hasta que el string aleatorio contenga la longitud ingresada.
            $num = rand() % strlen($salt);
            $tmp = substr($salt, $num, 1);
            $rand = $rand . $tmp;
            $i++;
        }

        if ($servicio->api == 1) {
            //Comprar con Envios Perros

            //Pasar guia a creada
            $newObj->guia = $rand;
            $newObj->estado = 1; //creada 
             $newObj->pdf = $base64_pdf;
            $newObj->save();

            $newObj->api_1 = json_decode($servicio->api_1);
            $newObj->usuario_id = null;
            $newObj->estado = 'Creada';

            return response()->json([
                'message'=>'Guía creada.',
                //'guia'=>$newObj,
                'guia'=>$newObj->guia,
            ], 200);

        }else if ($servicio->api == 2) {
            //Comprar con Mi Envio

            //Pasar guia a creada
            $newObj->guia = $rand;
            $newObj->estado = 1; //creada 
            $newObj->purchase_id_me = 194227;
            $newObj->purchase_status_me = 'PAYED';
            $newObj->pdf = 'https://api.internow.com.mx/archivos_uploads/guias_pdf/guia_sandbox.pdf';
            $newObj->save();

            $newObj->usuario_id = null;
            $newObj->api_2 = json_decode($servicio->api_2);
            $newObj->estado = 'Creada';

            return response()->json([
                'message'=>'Guía creada.',
                //'guia'=>$newObj,
                'guia'=>$newObj->guia,
            ], 200);

            

        }else if ($servicio->api == 3) {
            //Comprar con Envios Express

            //Pasar guia a creada
            $newObj->guia = $rand;
            $newObj->estado = 1; //creada 
            $newObj->pdf = $base64_pdf;
            $newObj->save();

            $newObj->api_3 = json_decode($servicio->api_3);
            $newObj->usuario_id = null;
            $newObj->estado = 'Creada';

            return response()->json([
                'message'=>'Guía creada.',
                //'guia'=>$newObj,
                'guia'=>$newObj->guia,
            ], 200);

            
        }
    }

    public function descagarGuia(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
        
            $resp_aux = $this->_autenticarClienteCrud($request);
            if ($resp_aux['status'] == 200) {
                $usuario = $resp_aux['user'];
            }else{
               return response()->json(['error'=>$resp_aux['error']], $resp_aux['status']); 
            }

        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'guia'=>'required|string'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $guia = \App\GuiaSandbox::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada'], 500);
        }

        //Api_1 = Envios Perros
        //Api_2 = Mi Envio
        //Api_3 = Envios Express

        //bandera_metodo 1 base64
        //bandera_metodo 2 link

        if ($guia->adjuntada == 1) {
            return response()->json([
                'bandera_metodo'=>2,
                'pdf'=>$guia->pdf
            ], 200);
        }

        if ($guia->api == 1) {
            return response()->json([
                'bandera_metodo'=>1,
                'pdf'=>$guia->pdf
            ], 200);
        }else if ($guia->api == 2) {
            return response()->json([
                'bandera_metodo'=>2,
                'pdf'=>$guia->pdf
            ], 200);
        }else if ($guia->api == 3) {
            return response()->json([
                'bandera_metodo'=>1,
                'pdf'=>$guia->pdf
            ], 200);
        }
        
    }

    public function cancelarGuia(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
        
            $resp_aux = $this->_autenticarClienteCrud($request);
            if ($resp_aux['status'] == 200) {
                $usuario = $resp_aux['user'];
            }else{
               return response()->json(['error'=>$resp_aux['error']], $resp_aux['status']); 
            }

        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'guia'=>'required|string'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        $guia = \App\GuiaSandbox::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada'], 500);
        }

        if ($guia->estado == 2) {
            return response()->json([
                'message'=>'La guía ya está en proceso de cancelación.',
            ], 200);
        }

        if ($guia->estado == 3) {
            return response()->json([
                'message'=>'La guía ya está cancelada.',
            ], 200);
        }

        //Pendiente
        if ($guia->estado == 0) {
            $guia->estado = 2;
            $guia->save();

            return response()->json([
                'message'=>'Guía en proceso de cancelación.',
            ], 200);
        }

        //Api_1 = Envios Perros
        //Api_2 = Mi Envio
        //Api_3 = Envios Express

        $guia->estado = 2;
        $guia->save();

        return response()->json([
            'message'=>'Guía en proceso de cancelación.',
        ], 200);
        
    }

}
