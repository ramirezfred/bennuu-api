<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use setasign\Fpdi\Fpdi;

use Carbon\Carbon;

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

use App\Http\Traits\ApiTeikerTrait;
use App\Http\Traits\ApiEnviaTodoTrait;
use App\Http\Traits\ApiCargoMartTrait;
use App\Http\Traits\ApiPak2GoTrait;

date_default_timezone_set('America/Mexico_City');

class GuiasController extends Controller
{
    use UtilitiesTrait;
    use ApiEnvioExpressTrait;
    use ApiEnviosPerrosTrait;
    use ApiMiEnvioTrait;
    use ApiEmissaryTrait;

    use ApiTeikerTrait;
    use ApiEnviaTodoTrait;
    use ApiCargoMartTrait;
    use ApiPak2GoTrait;

    public function getMisGuias(Request $request)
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

        $guias = \App\Guia::
            select('id','created_at','proveedor','servicio_tipo_aux','guia',
            'estado','total', 'remitente_id','destino_id','paquete_id',
            'tipo','usuario_id','api') 
            ->with(['remitente' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['destino' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['paquete' => function ($query) {
                $query->select('id','tipo','peso','recoleccion');
            }])
            //->where("usuario_id", $usuario->id)
            ->whereIn("usuario_id", $usuarios_ids)
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->where('estado', '<>', 4)
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($guias); $i++) { 
            if ($guias[$i]->estado == 0) {
                $guias[$i]->estado = 'Pendiente';
            }else if ($guias[$i]->estado == 1) {
                $guias[$i]->estado = 'Creada';
            }else if ($guias[$i]->estado == 2) {
                $guias[$i]->estado = 'Cancelación solicitada';
            }else if ($guias[$i]->estado == 3) {
                $guias[$i]->estado = 'Cancelada';
            }

            $rastreo = null;
            if ($guias[$i]->proveedor == 'Estafeta') {
                $rastreo = 
                    'https://cs.estafeta.com/es/Tracking/searchByGet?wayBill='.$guias[$i]->guia.'&wayBillType=0&isShipmentDetail=False';
            }else if ($guias[$i]->proveedor == 'RedPack') {
                $rastreo = 
                    'https://www.redpack.com.mx/es/rastreo/?guias='.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == '99Minutos') {
                $rastreo = 
                    'https://tracking.99minutos.com/search/'.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == 'AmPm') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'PaqueteExpress') {
                $rastreo = 
                    'https://www.paquetexpress.com.mx/rastreo/'.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == 'FedEx') {
                $rastreo = 
                    'https://www.fedex.com/apps/fedextrack/?action=track&tracknumbers='.$guias[$i]->guia.'&locale=es_US';
            }else if ($guias[$i]->proveedor == 'JTExpress') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'DHL') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'TresGuerras') {
                $rastreo = 
                    '';
            }

            $guias[$i]->rastreo = $rastreo;

        }

        return response()->json([
             'guias'=>$guias
        ], 200);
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
        // $validator = Validator::make($request->all(),[
        //     'guia'=>'required|string'
        // ]);
        // if ($validator->fails()) { 
        //     return response()->json(['error'=>'Error de validación',
        //         'detalle'=>$validator->errors(),
        //     ],500);
        // }

        $guia = \App\Guia::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada'], 500);
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable

        //bandera_metodo 1 base64
        //bandera_metodo 2 link

        if ($guia->adjuntada == 1) {
            // $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            return response()->json([
                'bandera_metodo'=>2,
                'pdf'=>$guia->pdf
                // 'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 5) {
            $document = $this->generatePdf($guia->pdf);
            if($guia->proveedor == 'Estafeta'){
                $document = $this->agregarStickerAPDF($document, $guia->api);
            }
            return response()->json([
                'bandera_metodo'=>2,
                'pdf'=> $document
            ], 200);
        }

        if ($guia->api == 6) {
            $document = $this->generatePdf($guia->pdf);
            // $document_logo = $this->agregarImagenAPDF($document, $guia->api);
            return response()->json([
                // 'bandera_metodo'=>1,
                // 'pdf'=>$guia->pdf,
                'bandera_metodo'=>2,
                'pdf'=> $document
            ], 200);
        }

        if ($guia->api == 7) {
            $responseCM = $this->_imprimirCM(
                $guia->guia
            );
    
            if ($responseCM['status'] == 200) {
    
                $binario = $responseCM['cargomart'];
    
                $document = $this->generatePdfCargoMat($binario);
                // $document_logo = $this->agregarImagenAPDF($document, $guia->api);

                return response()->json([
                    'bandera_metodo'=>2,
                    'pdf'=> $document
                ], 200);
    
            }
            //pruebas
            else{
                return response()->json([
                    'error'=>$responseCM['error'],
                    'responseCM'=>$responseCM
                ], 500);
            }
        }

        if ($guia->api == 8) {
            // $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            return response()->json([
                'bandera_metodo'=>2,
                'pdf'=> $guia->pdf
                // 'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 4) {
            // $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            if($guia->proveedor == 'Estafeta'){
                $document = $this->procesarConAPI($guia->pdf);
            }else{
                $document = $guia->pdf;
            }
            return response()->json([
                'bandera_metodo'=>2,
                // 'pdf'=> $guia->pdf
                'pdf'=> $document
            ], 200);
        }
        
    }

    public function descagarGuiaTest(Request $request)
    {
        
        $guia = \App\Guia::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada'], 500);
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable

        //bandera_metodo 1 base64
        //bandera_metodo 2 link

        if ($guia->adjuntada == 1) {
            $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            return response()->json([
                'bandera_metodo'=>2,
                // 'pdf'=>$guia->pdf
                'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 5) {
            $document = $this->generatePdf($guia->pdf);
            $document_logo = $this->agregarImagenAPDF($document, $guia->api);
            return response()->json([
                // 'bandera_metodo'=>1,
                // 'pdf'=>$guia->pdf,
                'bandera_metodo'=>2,
                'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 6) {
            $document = $this->generatePdf($guia->pdf);
            $document_logo = $this->agregarImagenAPDF($document, $guia->api);
            return response()->json([
                // 'bandera_metodo'=>1,
                // 'pdf'=>$guia->pdf,
                'bandera_metodo'=>2,
                'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 7) {
            $responseCM = $this->_imprimirCM(
                $guia->guia
            );
    
            if ($responseCM['status'] == 200) {
    
                $binario = $responseCM['cargomart'];
    
                $document = $this->generatePdfCargoMat($binario);
                $document_logo = $this->agregarImagenAPDF($document, $guia->api);

                return response()->json([
                    'bandera_metodo'=>2,
                    'pdf'=> $document_logo
                ], 200);
    
            }
            //pruebas
            else{
                return response()->json([
                    'error'=>$responseCM['error'],
                    'responseCM'=>$responseCM
                ], 500);
            }
        }

        if ($guia->api == 8) {
            $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            return response()->json([
                'bandera_metodo'=>2,
                // 'pdf'=> $guia->pdf
                'pdf'=> $document_logo
            ], 200);
        }

        if ($guia->api == 4) {
            // $document_logo = $this->agregarImagenAPDF($guia->pdf, $guia->api);
            $document_logo = $this->procesarConAPI($guia->pdf);
            return response()->json([
                'bandera_metodo'=>2,
                // 'pdf'=> $guia->pdf
                'pdf'=> $document_logo
            ], 200);
        }
        
    }

    public function generatePdf($base64_pdf)
    {
        // Decodificar la cadena Base64
        $pdf_content = base64_decode($base64_pdf);

        // Genera un nombre de archivo único
        $nombreArchivo = 'pdf_' . uniqid() . '.pdf';

        // Guarda el PDF en la carpeta "public" del directorio raíz
        Storage::disk('public_root')->put('pdfs/guias/'.$nombreArchivo, $pdf_content);

        // Obtiene la URL del archivo guardado
        $url = asset('pdfs/guias/' . $nombreArchivo);

        return $url;
    }

    public function generatePdfCargoMat($binario)
    {
        $pdf_content = $binario;

        // Genera un nombre de archivo único
        $nombreArchivo = 'pdf_' . uniqid() . '.pdf';

        // Guarda el PDF en la carpeta "public" del directorio raíz
        Storage::disk('public_root')->put('pdfs/guias/'.$nombreArchivo, $pdf_content);

        // Obtiene la URL del archivo guardado
        $url = asset('pdfs/guias/' . $nombreArchivo);

        return $url;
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

        $guia = \App\Guia::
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

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable

        if ($guia->api == 5) {
            
            $guia->estado = 2;
            $guia->save();

            return response()->json([
                'message'=>'Guía en proceso de cancelación.',
            ], 200);
        }

        if ($guia->api == 6) {

            $responseET = $this->_cancelarET($request->input('guia'));

            if ($responseET['status'] == 200) {
                $guia->estado = 2;
                $guia->save();

                return response()->json([
                    'message'=>'Guía en proceso de cancelación.',
                    'responseET' => $responseET
                ], 200);
            }else{
                return response()->json([
                    'error'=>$responseET['error'],
                    'responseET' => $responseET
                ], 500);
            }
            
            
        }

        if ($guia->api == 7) {

            $responseCM = $this->_cancelarCM($request->input('guia'));

            file_put_contents('log_guias.txt', print_r($responseCM, true), FILE_APPEND);

            if ($responseCM['status'] == 200) {
                $guia->estado = 2;
                $guia->save();

                return response()->json([
                    'message'=>'Guía en proceso de cancelación.',
                    'responseCM' => $responseCM
                ], 200);
            }else{
                return response()->json([
                    'error'=>'Error al cancelar',
                    'responseCM' => $responseCM
                ], 500);
            }
            
            
        }

        if ($guia->api == 4) {

            $responseP2G = $this->_cancelarP2G($request->input('guia'));

            file_put_contents('log_guias.txt', print_r($responseP2G, true), FILE_APPEND);

            if ($responseP2G['status'] == 200) {
                $guia->estado = 2;
                $guia->save();

                return response()->json([
                    'message'=>'Guía en proceso de cancelación.',
                    'responseP2G' => $responseP2G
                ], 200);
            }else{
                return response()->json([
                    'error'=>'Error al cancelar',
                    'responseP2G' => $responseP2G
                ], 500);
            }
            
            
        }
        
    }

    public function filterFechaGuias(Request $request, \App\Guia $guia)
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

        $guia = $guia->newQuery();

        if ($request->has('desde') && $request->has('hasta')) {
            if ($request->input('desde') != 'null' && $request->input('desde') != null && $request->input('desde') != '' && $request->input('hasta') != 'null' && $request->input('hasta') != null && $request->input('hasta') != '') {

                $f_desde = explode("/",$request->input('desde'));
                $f_desde_aux = date_create_from_format('Y-m-d' , $f_desde[2].'-'.$f_desde[1].'-'.$f_desde[0]);

                $f_hasta = explode("/",$request->input('hasta'));
                $f_hasta_aux = date_create_from_format('Y-m-d' , $f_hasta[2].'-'.$f_hasta[1].'-'.$f_hasta[0]);

                $guia->whereBetween(DB::raw('STR_TO_DATE(created_at,"%Y-%m-%d")'),
                    [
                        date_format($f_desde_aux, "Y-m-d"),
                        date_format($f_hasta_aux, "Y-m-d")
                    ]
                );
            }
        }

        $guias = $guia->
            select('id','created_at','proveedor','servicio_tipo_aux','guia',
            'estado','total', 'remitente_id','destino_id','paquete_id',
            'tipo','usuario_id','api') 
            ->with(['remitente' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['destino' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['paquete' => function ($query) {
                $query->select('id','tipo','peso','recoleccion');
            }])
            //->where("usuario_id", $usuario->id)
            ->with(['sobrepeso' => function ($query) {
                $query->select('id','created_at','estado','guia_id',
                'usuario_id','total','observaciones');
            }]) 
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->where('estado', '<>', 4)
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($guias); $i++) { 
            if ($guias[$i]->estado == 0) {
                $guias[$i]->estado = 'Pendiente';
            }else if ($guias[$i]->estado == 1) {
                $guias[$i]->estado = 'Creada';
            }else if ($guias[$i]->estado == 2) {
                $guias[$i]->estado = 'Cancelación solicitada';
            }else if ($guias[$i]->estado == 3) {
                $guias[$i]->estado = 'Cancelada';
            }

            $rastreo = null;
            if ($guias[$i]->proveedor == 'Estafeta') {
                $rastreo = 
                    'https://cs.estafeta.com/es/Tracking/searchByGet?wayBill='.$guias[$i]->guia.'&wayBillType=0&isShipmentDetail=False';
            }else if ($guias[$i]->proveedor == 'RedPack') {
                $rastreo = 
                    'https://www.redpack.com.mx/es/rastreo/?guias='.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == '99Minutos') {
                $rastreo = 
                    'https://tracking.99minutos.com/search/'.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == 'AmPm') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'PaqueteExpress') {
                $rastreo = 
                    'https://www.paquetexpress.com.mx/rastreo/'.$guias[$i]->guia;
            }else if ($guias[$i]->proveedor == 'FedEx') {
                $rastreo = 
                    'https://www.fedex.com/apps/fedextrack/?action=track&tracknumbers='.$guias[$i]->guia.'&locale=es_US';
            }else if ($guias[$i]->proveedor == 'JTExpress') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'DHL') {
                $rastreo = 
                    '';
            }else if ($guias[$i]->proveedor == 'TresGuerras') {
                $rastreo = 
                    '';
            }

            $guias[$i]->rastreo = $rastreo;

            if ($guias[$i]->sobrepeso) {
                if ($guias[$i]->sobrepeso->estado == 0) {
                    $guias[$i]->sobrepeso->estado = 'Pendiente';
                }else if ($guias[$i]->sobrepeso->estado == 1) {
                    $guias[$i]->sobrepeso->estado = 'Pagado';
                } 
            }

        }

        return response()->json([
             'guias'=>$guias
        ], 200);
    }

    public function aprobarCancelacion(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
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

        $guia = \App\Guia::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada.'], 500);
        }

        $usuario = \App\User::find($guia->usuario_id);
        if(count($usuario)==0){
            return response()->json(['error'=>'Usuario no encontrado.'], 500);
        }

        // $proveedor = \App\Sistema::
        //     where("api", $guia->api)
        //     ->first();
        // if(count($proveedor)==0){
        //     return response()->json(['error'=>'Proveedor de API no encontrado.'], 500);
        // }

        if ($guia->estado != 2) {
            return response()->json([
                'error'=>'La guía no está en proceso de cancelación.',
            ], 500);
        }

        //cancelar guia
        $guia->estado = 3;
        $guia->save();

        //Regresar el saldo al usuario
        $newSaldo = $usuario->saldo + $guia->total;
        $usuario->saldo = $newSaldo;
        $usuario->save();

        // //Regresar saldo al proveedor de API
        // $newSaldo2 = $proveedor->saldo + $guia->total;
        // $proveedor->saldo = $newSaldo2;
        // $proveedor->save();

        return response()->json([
            'message'=>'Guía cancelada.',
        ], 200);
 
    }

    public function adjuntarGuia(Request $request)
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
            'guia'=>'required|string',
            'pdf'=>'required|string',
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

        if($guia->estado != 0){
            return response()->json(['error'=>'Solo es posible adjuntar guía cuando el estado de dicha guía es Pendiente.'], 500);
        }

        $guia->estado = 1;
        $guia->guia = $request->input('guia');
        $guia->pdf = $request->input('pdf');
        $guia->adjuntada = 1;
        $guia->estado = 1;
        $guia->save();

        $rastreo = null;
        if ($guia->proveedor == 'Estafeta') {
            $rastreo = 
                'https://cs.estafeta.com/es/Tracking/searchByGet?wayBill='.$guia->guia.'&wayBillType=0&isShipmentDetail=False';
        }else if ($guia->proveedor == 'RedPack') {
            $rastreo = 
                'https://www.redpack.com.mx/es/rastreo/?guias='.$guia->guia;
        }else if ($guia->proveedor == '99Minutos') {
            $rastreo = 
                'https://tracking.99minutos.com/search/'.$guia->guia;
        }else if ($guia->proveedor == 'AmPm') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'PaqueteExpress') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'FedEx') {
            $rastreo = 
                'https://www.fedex.com/apps/fedextrack/?action=track&tracknumbers='.$guia->guia.'&locale=es_US';
        }else if ($guia->proveedor == 'JTExpress') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'DHL') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'TresGuerras') {
            $rastreo = 
                '';
        }

        return response()->json([
            'message'=>'Guía adjuntada.',
            'rastreo'=>$rastreo
        ], 200);      
       
    }

    public function buscarGuia(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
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

        $guia = \App\Guia::
            select('id','created_at','proveedor','servicio_tipo_aux','guia',
            'estado','total','remitente_id','destino_id','paquete_id'
            ,'tipo','usuario_id','api') 
            ->with(['remitente' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['destino' => function ($query) {
                $query->select('id','nombre','apellido','cp');
            }])
            ->with(['paquete' => function ($query) {
                $query->select('id','tipo','peso');
            }])
            ->with(['sobrepeso' => function ($query) {
                $query->select('id','created_at','estado','guia_id',
                'usuario_id','total','observaciones');
            }]) 
            ->with(['usuario' => function ($query) {
                $query->select('id','email');
            }])
            ->where("guia", $request->input('guia'))
            ->first();

        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada.'], 500);
        }
 
        if ($guia->estado == 0) {
            $guia->estado = 'Pendiente';
        }else if ($guia->estado == 1) {
            $guia->estado = 'Creada';
        }else if ($guia->estado == 2) {
            $guia->estado = 'Cancelación solicitada';
        }else if ($guia->estado == 3) {
            $guia->estado = 'Cancelada';
        }

        $rastreo = null;
        if ($guia->proveedor == 'Estafeta') {
            $rastreo = 
                'https://cs.estafeta.com/es/Tracking/searchByGet?wayBill='.$guia->guia.'&wayBillType=0&isShipmentDetail=False';
        }else if ($guia->proveedor == 'RedPack') {
            $rastreo = 
                'https://www.redpack.com.mx/es/rastreo/?guias='.$guia->guia;
        }else if ($guia->proveedor == '99Minutos') {
            $rastreo = 
                'https://tracking.99minutos.com/search/'.$guia->guia;
        }else if ($guia->proveedor == 'AmPm') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'PaqueteExpress') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'FedEx') {
            $rastreo = 
                'https://www.fedex.com/apps/fedextrack/?action=track&tracknumbers='.$guia->guia.'&locale=es_US';
        }else if ($guia->proveedor == 'JTExpress') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'DHL') {
            $rastreo = 
                '';
        }else if ($guia->proveedor == 'TresGuerras') {
            $rastreo = 
                '';
        }

        $guia->rastreo = $rastreo;

        if ($guia->sobrepeso) {
            if ($guia->sobrepeso->estado == 0) {
                $guia->sobrepeso->estado = 'Pendiente';
            }else if ($guia->sobrepeso->estado == 1) {
                $guia->sobrepeso->estado = 'Pagado';
            } 
        }
        

        return response()->json([
            'message'=>'Guía encontrada.',
            'guia'=>$guia
        ], 200);
 
    }

    /*Retorna los contadores del dia actual*/
    public function contador(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
        $mes_actual = date("m");
        $anio_actual = date("Y");

        $guias = \App\Guia::
            where(DB::raw('DAY(created_at)'),$dia_actual)
            ->where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->count();

        return response()->json([
            'guias'=>$guias,
        ], 200);

    }

    public function rastrearGuia(Request $request)
    {
        // $resp = $this->_autenticarAdminCrud($request);
        // if ($resp['status'] == 200) {
        //     $admin = $resp['user'];
        // }else{
        
        //     $resp_aux = $this->_autenticarClienteCrud($request);
        //     if ($resp_aux['status'] == 200) {
        //         $usuario = $resp_aux['user'];
        //     }else{
        //        return response()->json(['error'=>$resp_aux['error']], $resp_aux['status']); 
        //     }

        // }

        $guia = \App\Guia::
            where("guia", $request->input('guia'))
            ->first();
        if(count($guia)==0){
            return response()->json(['error'=>'Guía no encontrada'], 500);
        }

        //Api_1 = 
        //Api_2 = 
        //Api_3 = 
        //Api_4 = Pak2Go
        //Api_5 = Teiker
        //Api_6 = EnviaTodo
        //Api_7 = CargoMart
        //Api_8 = Manuable


        if (
            $guia->api == 5
        ) {
            $responseTK = $this->_rastrearTK(
                $guia->guia
                //$request->input('guia')
            );

            if ($responseTK['status'] == 200 && $responseTK['flag_rastreo'] == true) {

                $propiedad = $request->input('guia');

                return response()->json([
                    'api'=>$guia->api,
                    'flag_rastreo'=>$responseTK['flag_rastreo'],
                    'message'=>$responseTK['message'],
                    'Status'=>$responseTK['teiker']->$propiedad->Status,
                    'TrackingData'=>$responseTK['teiker']->$propiedad->TrackingData,
                ], 200);
      
            }
            else if($responseTK['status'] == 200 && $responseTK['flag_rastreo'] == false){
                return response()->json([
                    'api'=>$guia->api,
                    'flag_rastreo'=>$responseTK['flag_rastreo'],
                    'message'=>$responseTK['message'],
                    'Status'=>null,
                    'TrackingData'=>[],
                    'responseTK'=>$responseTK
                ], 200);
            }
            else{
                return response()->json([
                    'error'=>$responseTK['error'],
                    'responseTK'=>$responseTK
                ], 500);
            }
        }else if($guia->api == 7){

            $Status = '';
            $TrackingData = [];

            $responseCM = $this->_rastrearCM(
                $guia->guia
                //$request->input('guia')
            );

            if ($responseCM['status'] == 200) {

                // Extraer el contenido JSON real
                preg_match('/Resultado\((\[.*\])\)/', $responseCM['cargomart'], $matches);

                if (isset($matches[1])) {
                    $json_data = $matches[1];

                    // Decodificar la respuesta JSON
                    $data = json_decode($json_data, true); // 'true' para convertirlo en array asociativo

                    // Verificar si la decodificación fue exitosa
                    if (json_last_error() === JSON_ERROR_NONE) {
                        if (!empty($data)) {
                            // Procesar los datos
                            foreach ($data as $item) {
                                // Acceder a los datos individuales
                                $fecha = $item['fecha'];
                                $hora = $item['hora'];
                                $sucursal = $item['sucursal'];
                                $status = $item['status'];
                                $eventoId = $item['eventoId'];
                                $eventoDescripcion = $item['eventoDescripcion'];
                                $eventoImagen = $item['eventoImagen'];
                                $sucursalOrigen = $item['sucursalOrigen'];
                                $promesa = $item['promesa'];
                                $ciudadDestino = $item['ciudadDestino'];
                                $ciudadEvento = $item['ciudadEvento'];
                                $guia_aux = $item['guia'];
                                $rastreo = $item['rastreo'];
                                $referencia = $item['referencia'];
                                $tipoEntrega = $item['tipoEntrega'];
                                $fechahora = $item['fechahora'];
                                $sucursalDestino = $item['sucursalDestino'];

                                // Aquí puedes hacer lo que necesites con los datos
                                $resul = (object) [
                                    'fecha' => $fecha,
                                    'lugar' => $sucursal,
                                    'descripcion' => $status
                                ];
                
                                array_push($TrackingData,$resul);

                                $Status = $status;
                            }

                            return response()->json([
                                'api'=>$guia->api,
                                'message'=>'',
                                'detalle'=>'',
                                'flag_rastreo'=>true,
                                'Status'=>$Status,
                                'TrackingData'=>$TrackingData
                            ], 200);

                        } else {
                            //echo "La respuesta JSON está vacía.\n";

                            return response()->json([
                                'api'=>$guia->api,
                                'message'=>'Rastreo no disponible',
                                'detalle'=>'La respuesta JSON está vacía.',
                                'flag_rastreo'=>false,
                                'Status'=>$Status,
                                'TrackingData'=>$TrackingData
                            ], 200);
                        }
                    } else {
                        // Manejar el error de decodificación
                        //echo "Error al decodificar el JSON: " . json_last_error_msg();
                        
                        return response()->json([
                            'api'=>$guia->api,
                            'message'=>'Rastreo no disponible',
                            'detalle'=>'Error al decodificar el JSON',
                            'flag_rastreo'=>false,
                            'Status'=>$Status,
                            'TrackingData'=>$TrackingData
                        ], 200);
                    }
                } else {
                    //echo "No se pudo extraer el contenido JSON de la respuesta.\n";

                    return response()->json([
                        'api'=>$guia->api,
                        'message'=>'Rastreo no disponible',
                        'detalle'=>'No se pudo extraer el contenido JSON de la respuesta.',
                        'flag_rastreo'=>false,
                        'Status'=>$Status,
                        'TrackingData'=>$TrackingData
                    ], 200);
                }

            }
            //pruebas
            else{
                return response()->json([
                    'error'=>'Rastreo no disponible',
                    'responseCM'=>$responseCM
                ], 500);
            }

        }else if (
            $guia->api == 4
        ) {
            $responseP2G = $this->_rastrearP2G(
                $guia->guia
                //$request->input('guia')
            );

            if ($responseP2G['status'] == 200 ) {

                $TrackingData = [];

                for ($i=0; $i < count($responseP2G['pak2go']->events); $i++) {
                    
                    $resul = (object) [
                        'fecha' => $responseP2G['pak2go']->events[$i]->checkpoint_time,
                        'lugar' => $responseP2G['pak2go']->events[$i]->event_city,
                        'descripcion' => $responseP2G['pak2go']->events[$i]->status_text
                    ];
    
                    array_push($TrackingData,$resul);
                }

                return response()->json([
                    'api'=>$guia->api,
                    'flag_rastreo'=>true,
                    'message'=>'',
                    'Status'=>$responseP2G['pak2go']->status,
                    'TrackingData'=>$TrackingData,
                ], 200);
      
            }else{
                return response()->json([
                    'error'=>$responseP2G['error'],
                    'responseP2G'=>$responseP2G
                ], 500);
            }
        }else{
            return response()->json([
                'error'=>'Rastreo no disponible para esta API',
            ],500);
        }

        
        
    }

    public function agregarImagenAPDF($pdfUrl, $api)
    {
        // Descargar el archivo PDF temporalmente
        $pdfPath = storage_path('app/temp_pdf.pdf');
        file_put_contents($pdfPath, file_get_contents($pdfUrl));

        // Ruta de la imagen fija en public
        if($api == "8"){
            //Manuable
            $imagePath = public_path('images/LogoBennuu2.png');
        }else{
            $imagePath = public_path('images/LogoBennuu.png');
        }

        // Ruta para guardar el nuevo PDF
        $outputDirectory = public_path('pdfs/guias_logo'); // Carpeta de salida
        if (!file_exists($outputDirectory)) {
            mkdir($outputDirectory, 0777, true); // Crear la carpeta si no existe
        }

        // Genera un nombre de archivo único
        $nombreArchivo = 'pdf_' . uniqid() . '.pdf';

        $newPdfPath = $outputDirectory . '/' . $nombreArchivo;

        // Crear el nuevo PDF con la imagen
        $this->procesarPDF($pdfPath, $imagePath, $newPdfPath, $api);

        // Retornar la URL del nuevo archivo
        $newPdfUrl = asset('pdfs/guias_logo/'.$nombreArchivo);
        // return response()->json(['url' => $newPdfUrl], 200);
        return $newPdfUrl;
    }

    public function agregarStickerAPDF($pdfUrl, $api)
    {
        // Descargar el archivo PDF temporalmente
        $pdfPath = storage_path('app/temp_pdf.pdf');
        file_put_contents($pdfPath, file_get_contents($pdfUrl));

        // Ruta para guardar el nuevo PDF
        $outputDirectory = public_path('pdfs/guias_logo'); // Carpeta de salida
        if (!file_exists($outputDirectory)) {
            mkdir($outputDirectory, 0777, true); // Crear la carpeta si no existe
        }

        // Genera un nombre de archivo único
        $nombreArchivo = 'pdf_' . uniqid() . '.pdf';

        $newPdfPath = $outputDirectory . '/' . $nombreArchivo;

        // Crear el nuevo PDF con el sticker
        $this->procesarPDF2($pdfPath, $newPdfPath, $api);

        // Retornar la URL del nuevo archivo
        $newPdfUrl = asset('pdfs/guias_logo/'.$nombreArchivo);
        // return response()->json(['url' => $newPdfUrl], 200);
        return $newPdfUrl;
    }

    private function procesarPDF($pdfPath, $imagePath, $outputPath, $api)
    {
        // Cargar la clase FPDF si no se carga automáticamente
        if (!class_exists('FPDF')) {
            require_once base_path('vendor/setasign/fpdf/fpdf.php');
        }

        $pdf = new FPDI();

        // Cargar el archivo PDF original
        $pageCount = $pdf->setSourceFile($pdfPath);

        // Iterar sobre las páginas
        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);

            // Agregar una nueva página con las dimensiones de la plantilla
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            // Solo agregar la imagen en la primera página
            if ($pageNo === 1) {

                if($api == "8"){
                    //Manuable
                    $pdf->Image($imagePath, $size['width'] - 50, 80, 18); // Ajustar coordenadas y tamaño
                }else if($api == "4"){
                    //Pak2Go no poner imagen
                    // $pdf->Image($imagePath, 1, 7, 18); // Ajustar coordenadas y tamaño
                }else{
                    $pdf->Image($imagePath, $size['width'] - 25, 7, 18); // Ajustar coordenadas y tamaño
                }

            }
        }

        // Guardar el archivo modificado
        $pdf->Output('F', $outputPath);
    }

    private function procesarPDF2($pdfPath, $outputPath, $api)
    {
        if (!class_exists('FPDF')) {
            require_once base_path('vendor/setasign/fpdf/fpdf.php');
        }

        $pdf = new FPDI();
        $pageCount = $pdf->setSourceFile($pdfPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);

            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            if ($pageNo === 1) {
                // 1. Establecer el color de relleno a Blanco (RGB: 255, 255, 255)
                $pdf->SetFillColor(255, 255, 255);
                
                // 2. Establecer el color de la línea a Blanco (para que no tenga borde negro)
                $pdf->SetDrawColor(255, 255, 255);

                if ($api == "4") {
                    // Dibujar rectángulo: x, y, ancho, alto, estilo ('F' = Fill/Relleno)
                    $pdf->Rect(4, 32, 4, 34, 'F');
                } else {
                    // Dibujar rectángulo: x, y, ancho, alto, estilo ('F' = Fill/Relleno)
                    $pdf->Rect(4, 32, 4, 34, 'F');
                }
            }
        }

        $pdf->Output('F', $outputPath);
    }

    private function procesarConAPI($pdfPath) {
        $apiKey = "ramirez.fred016@gmail.com_WluSHOgtakrowfwg4GGNPgKl6rb2pTceVc0hziRS2ry7hQ9cUwznzjTqH3cH5ADc";
        
        // 1. Subir archivo y añadir recuadro (Endpoint de PDF.co)
        $url = "https://api.pdf.co/v1/pdf/edit/add";

        // Configuración del recuadro (x, y, ancho, alto)
        $payload = [
            "url" => $pdfPath, // Puede ser una URL pública o tendrías que subir el archivo primero
            "name" => "guia.pdf",
            "inline" => true,
            "images" => [
                [
                    "url"=> "https://api.bennuu.mx/images/blanco.png",
                    "x"=> 4,
                    "y"=> 110,
                    "pages"=> "0",
                    //"link"=> "www.pdf.co"
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "x-api-key: $apiKey",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $result = json_decode($response);
        curl_close($ch);

        if ($result->error == false) {
            // Descargar el archivo procesado de la URL que te da la API
            // file_put_contents($outputPath, file_get_contents($result->url));
            return $result->url;
        } else {
            // throw new \Exception("Error API: " . $result->message);
            return $pdfPath;
        }
    }

    public function eliminarGuiaPendiente(Request $request, $guia_id)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $guia = \App\Guia::
            where("id", $guia_id)
            ->first();
        if(!$guia){
            return response()->json(['error'=>'Registro no encontrado'], 500);
        }

        // Define la fecha mínima permitida
        $fechaLimite = Carbon::createFromDate(2025, 6, 1); // 1 de junio de 2025

        // Compara el created_at de la guía con la fecha límite
        if ($guia->created_at->lt($fechaLimite)) { // 'lt' significa 'less than' (menor que)
            // La fecha de creación es menor que el 1 de junio de 2025
            return response()->json(['error'=>'La fecha de creación de la guía no puede ser anterior al 1 de junio de 2025.'], 500);
        }

        if ($guia->estado != 0 && $guia->estado != 4) {
            return response()->json([
                'message'=>'Solo se pueden eliminar las guías con estado Pendiente.',
            ], 200);
        }

        if ($guia->estado == 4) {
            return response()->json([
                'message'=>'La guía ya está eliminada.',
            ], 200);
        }

        //Eliminada
        $guia->estado = 4;
        $guia->save();

        //guia normal
        if($guia->tipo == 1){

            //reponer saldo a la cuenta padre
            if($usuario->padre_id){
                $usuario_padre=\App\User::find($usuario->padre_id);
        
                $usuario_padre->saldo = $usuario_padre->saldo + $guia->total;
                $usuario_padre->save();

            }else{
        
                $usuario->saldo = $usuario->saldo + $guia->total;
                $usuario->save();

            }

        }
        //guia prepagada
        else if($guia->tipo == 2){

            $pakPrepagado = \App\PaquetePrepagado::find($guia->paquete_prepagado_id);

            if($pakPrepagado){
                //Disminuir el contador de guias prepagadas generadas
                $pakPrepagado->count_generadas = $pakPrepagado->count_generadas - 1;
                $pakPrepagado->save();
            }

        }

        $tipo = ($guia->tipo == 1) ? 'Normal' : (($guia->tipo == 2) ? 'Prepagada' : 'Desconocido');

        try {
            $this->emailGuiaEliminada($guia->id, $tipo, $usuario->email); 
        } catch (Exception $e) {
            
        }
 

        return response()->json([
            'message'=>'Guía eliminada exitosamente.',
        ], 200);
        
    }

    public function emailGuiaEliminada($guia_id, $tipo, $usuario)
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

        $subject = 'Guía Eliminada';

        $correo = 'hola@bennuu.mx';
        // $correo = 'ramirez.fred@hotmail.com';

        $data = array(
            'guia_id' => $guia_id,
            'tipo' => $tipo,
            'usuario' => $usuario,
        );

        //Enviamos el correo 
        Mail::send('emails.guia_eliminada', $data, function($msj) use ($correo,$subject){
            $msj->from('hola@bennuu.mx', 'Bennuu');
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }

 
}
