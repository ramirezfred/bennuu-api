<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use App\Http\Traits\ApiTeikerTrait;
use App\Http\Traits\ApiEnviaTodoTrait;
use App\Http\Traits\ApiCargoMartTrait;
use App\Http\Traits\ApiManuableTrait;
use App\Http\Traits\ApiPak2GoTrait;

// use Illuminate\Support\Facades\Validator; // Importar Validator
use setasign\Fpdi\Fpdi;

class PruebasController extends Controller
{
    use ApiTeikerTrait;
    use ApiEnviaTodoTrait;
    use ApiCargoMartTrait;
    use ApiManuableTrait;
    use ApiPak2GoTrait;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function productos()
    {
        //$orginPath = public_path().'/prueba.txt';

        $txt_file = fopen($orginPath,'r');
        $a = 1;
        while ($line = fgets($txt_file)) {
            $columns=explode(";",$line);

            $newObj=\App\CatalogoProducto::create([
                'c_claveprodserv' => $columns[0],
                'descripcion' => $columns[1],
                'palabras_similares' => $columns[2],
            ]);

            $a++;
        }
        fclose($txt_file);

        return $a;
    }

    public function catalogoProductos(Request $request)
    {
        $termino = $request->input('termino');

        $productos = \App\CatalogoProducto::
            where("c_claveprodserv", "like", '%'.$termino.'%')
            ->orWhere("descripcion", "like", '%'.$termino.'%')
            ->orWhere("palabras_similares", "like", '%'.$termino.'%')
            ->get();

        return response()->json(['productos'=>$productos], 200);
    }

    public function medidas()
    {
        //$orginPath = public_path().'/prueba.txt';

        $txt_file = fopen($orginPath,'r');
        $a = 1;
        while ($line = fgets($txt_file)) {
            $columns=explode(";",$line);

            $newObj=\App\CatalogoMedida::create([
                'clave' => $columns[0],
                'nombre' => $columns[1],
            ]);

            $a++;
        }
        fclose($txt_file);

        return $a;
    }

    public function calculoComision($peso, $precio)
    {
        $comision = 0;
        $peso = intval($peso);
        $precio = floatval($precio);

        if ($peso >= 1 && $peso <= 2) {
            $comision = 7; //pesos
        }else if ($peso >= 3) {
            //20% del precio
            $comision = (floor($precio) * 20)/100;
        }

        return response()->json([
            'comision'=>$comision,
        ], 200);
    }

    public function calculoPesoCotizar($alto, $ancho, $largo, $peso)
    {
        $peso_masa = intval($peso);
        $peso_volumetrico = 0;
        $peso_cotizar = 0;

        $peso_volumetrico = (intval($largo) * intval($ancho) * intval($alto)) / 5000;
        $peso_volumetrico = ceil($peso_volumetrico);

        if ($peso_masa >= $peso_volumetrico) {
            $peso_cotizar = $peso_masa;
        }else{
            $peso_cotizar = $peso_volumetrico;
        }

        return response()->json([
            'peso_cotizar'=>$peso_cotizar,
        ], 200);
    }

    public function cotizar(Request $request)
    {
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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $paquete = \App\Paquete::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($paquete)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Paquete)'], 500);
        }

        $resultadosTK = [];

        $responseTK = $this->_cotizarTK(
            $remitente->cp,

            $destino->cp,

            $paquete->tipo,
            $paquete->descripcion,
            $paquete->largo,
            $paquete->alto,
            $paquete->ancho,
            $paquete->peso
            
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
                    if(strstr($Cobertura, 'normal')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'siguiente')){
                        $servicio_tipo_aux = 'express';
                        $flag_validado = true;
                    }
                }else if(strstr($imagen, 'dhl')){
                    $proveedor_nom = 'DHL';
                    if(strstr($Cobertura, 'terrestre')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'express')){
                        $servicio_tipo_aux = 'express';
                        $flag_validado = true;
                    }
                }else if(strstr($imagen, 'redpack')){
                    $proveedor_nom = 'RedPack';
                    if(strstr($Cobertura, 'normal')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'express')){
                        $servicio_tipo_aux = 'express';
                        $flag_validado = true;
                    }
                }else if(strstr($imagen, 'pe.png')){
                    $proveedor_nom = 'PaqueteExpress';
                    if(strstr($Cobertura, 'normal')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'sin recolección')){
                        $servicio_tipo_aux = 'express';
                        $flag_validado = true;
                    }
                }else if(strstr($imagen, 'jt.png')){
                    $proveedor_nom = 'JTExpress';
                    if(strstr($Cobertura, 'terrestre')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'siguiente')){
                        $servicio_tipo_aux = 'express';
                        $flag_validado = true;
                    }
                }else if(strstr($imagen, 'estafeta')){
                    $proveedor_nom = 'Estafeta';
                    if(strstr($Cobertura, 'terrestre')){
                        $servicio_tipo_aux = 'estandar';
                        $flag_validado = true;
                    }else if(strstr($Cobertura, 'siguiente')){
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

                    ];

                    array_push($resultadosTK,$resul);
                }
            }
            
            return response()->json([
                'resultadosTK'=>$resultadosTK,
                //'tarifas'=> $tarifas,
                'responseTK'=>$responseTK
            ], 200);
        }
        //pruebas
        else{
            return $responseTK;
        }
    }

    public function zipCode($zip_code)
    {

        $responseET = $this->_getZipCodeET($zip_code);

        if ($responseET['status'] == 200) {

            return response()->json([
                'responseET'=>$responseET
            ], 200);
        }
        //pruebas
        else{
            return $responseET;
        }
    }

    public function cotizarET1()
    {

        $shipping_type = "package";

        $origin_full_name = "CESAR ALEXIS FAJARDO FLORES";
        $origin_telephone = "4921952109";
        $origin_street = "AV HIDALGO";
        $origin_ext_number = "70";
        $origin_int_number = "1A";
        $origin_zip_code = "98630";
        $origin_suburb = "Tacoaleche";
        $origin_municipality = "Guadalupe";
        $origin_town = "Guadalupe";
        $origin_state = "Zacatecas";
        $origin_state_code = "ZS";
        $origin_reference = "CASA AMARILLA";

        $destination_full_name = "ALEXITO 2";
        $destination_telephone = "8127685428";
        $destination_street = "CONGRESO DE CHILPANCINGO";
        $destination_ext_number = "511";
        $destination_int_number = "1A";
        $destination_zip_code = "66612";
        $destination_suburb = "Manantial II";
        $destination_municipality = "Apodaca";
        $destination_town = "Apodaca";
        $destination_state = "Nuevo León";
        $destination_state_code = "NL";
        $destination_reference = "ASDFSFSDF";

        $package_product_type = "01010101";
        $package_unit_type = "X1A";
        $package_content = "ZAPATOS";
        $package_amount_pkg = 500;
        $package_height = 5;
        $package_width = 5;
        $package_length = 5;
        $package_weight = 0.5;
        $package_real_weight = 0.5;
        $package_volumetric_weight = 0.03;
        $package_bill_weight = 0.5;

        $proveedoresET = [
            [
                'ESTAFETA',
                'Estafeta',
            ],
            [
                'REDPACK',
                'RedPack',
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
                'J&T EXPRESS',
                'JTExpress',
            ],
            [
                'DHL',
                'DHL',
            ],
        ];
        $resultadosET = [];

        $responseET = $this->_cotizarET(
            $shipping_type,

            $origin_full_name,
            $origin_telephone,
            $origin_street,
            $origin_ext_number,
            $origin_int_number,
            $origin_zip_code,
            $origin_suburb,
            $origin_municipality,
            $origin_town,
            $origin_state,
            $origin_state_code,
            $origin_reference,

            $destination_full_name,
            $destination_telephone,
            $destination_street,
            $destination_ext_number,
            $destination_int_number,
            $destination_zip_code,
            $destination_suburb,
            $destination_municipality,
            $destination_town,
            $destination_state,
            $destination_state_code,
            $destination_reference,

            $package_product_type,
            $package_unit_type,
            $package_content,
            $package_amount_pkg,
            $package_height,
            $package_width,
            $package_length,
            $package_weight,
            $package_real_weight,
            $package_volumetric_weight,
            $package_bill_weight
        );

        if ($responseET['status'] == 200) {

            $tarifas = $responseET['envia_todo']->data->rates;

            for ($i=0; $i < count($tarifas); $i++) { 

                if($tarifas[$i]->status == true){

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;
                    if($proveedor->via_transport == "TERRESTRE"){
                        $servicio_tipo_aux = "estandar";
                    }else if($proveedor->via_transport == "AEREO"){
                        $servicio_tipo_aux = "express";
                    }

                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresET); $j++) { 
                        if($proveedor->provider_name == $proveedoresET[$j][0]){
                            $proveedor_nom = $proveedoresET[$j][1];
                        }
                    }

                    if($servicio_tipo_aux && $proveedor_nom){

                        $proveedor->uuid = $responseET['envia_todo']->data->transaction->uuid;

                        $resul = (object) [
                            'api' => 6,
                            'api_proveedor' => 'EnviaTodo',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->service_name,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->charge->total),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->estimated_date.' '.$proveedor->delivery_mode,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => null,
                            'api_6' => $proveedor,
                        ];

                        $flag_esta = false;
                        for ($j=0; $j < count($resultadosET); $j++) { 
                            if(
                                $resultadosET[$j]->proveedor == $resul->proveedor &&
                                $resultadosET[$j]->servicio_tipo_aux == $resul->servicio_tipo_aux
                            ){
                                $flag_esta = true;
                                if($resultadosET[$j]->precio > $resul->precio){
                                    $resultadosET[$j] = $resul;
                                }
                            }
                        }

                        if(!$flag_esta){
                            array_push($resultadosET,$resul);
                        }
                        
                    
                    }
                }
            }
            
            return response()->json([
                'resultadosET'=>$resultadosET,
                'responseET'=>$responseET
            ], 200);
        }
        //pruebas
        else{
            return $responseET;
        }
    }

    public function cotizarET(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $paquete = \App\Paquete::where("cotizacion_id", $request->input('cotizacion_id'))->first();
        if(count($paquete)==0){
            return response()->json(['error'=>'Flujo inválido (Sin Paquete)'], 500);
        }

        
        $proveedoresET = [
            [
                'ESTAFETA',
                'Estafeta',
            ],
            [
                'REDPACK',
                'RedPack',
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
                'J&T EXPRESS',
                'JTExpress',
            ],
            [
                'DHL',
                'DHL',
            ],
        ];
        $resultadosET = [];

        $responseET = $this->_cotizarET(
            $paquete->tipo,

            $remitente->nombre.' '.$remitente->apellido,
            $remitente->telefono,
            $remitente->calle,
            $remitente->num_exterior,
            $remitente->num_interior,
            $remitente->cp,
            $remitente->colonia,
            $remitente->ciudad,
            $remitente->ciudad,
            $remitente->estado,
            $remitente->estado_code,
            $remitente->referencia,

            $destino->nombre.' '.$destino->apellido,
            $destino->telefono,
            $destino->calle,
            $destino->num_exterior,
            $destino->num_interior,
            $destino->cp,
            $destino->colonia,
            $destino->ciudad,
            $destino->ciudad,
            $destino->estado,
            $destino->estado_code,
            $destino->referencia,

            $paquete->claveProdServ,
            $paquete->clave_unidad,
            $paquete->descripcion_producto,
            $paquete->valor_mercancia,
            $paquete->alto,
            $paquete->ancho,
            $paquete->largo,
            $paquete->peso_masa,
            $paquete->peso_masa,
            $paquete->peso_vol,
            $paquete->peso
        );

        if ($responseET['status'] == 200) {

            $tarifas = $responseET['envia_todo']->data->rates;

            for ($i=0; $i < count($tarifas); $i++) { 

                if($tarifas[$i]->status == true){

                    $proveedor = $tarifas[$i];

                    $servicio_tipo_aux = null;
                    if($proveedor->via_transport == "TERRESTRE"){
                        $servicio_tipo_aux = "estandar";
                    }else if($proveedor->via_transport == "AEREO"){
                        $servicio_tipo_aux = "express";
                    }

                    $proveedor_nom = null;
                    for ($j=0; $j < count($proveedoresET); $j++) { 
                        if($proveedor->provider_name == $proveedoresET[$j][0]){
                            $proveedor_nom = $proveedoresET[$j][1];
                        }
                    }

                    if($servicio_tipo_aux && $proveedor_nom){

                        $proveedor->uuid = $responseET['envia_todo']->data->transaction->uuid;

                        $resul = (object) [
                            'api' => 6,
                            'api_proveedor' => 'EnviaTodo',
                            'proveedor' => $proveedor_nom,
                            'servicio_tipo' => $proveedor->service_name,
                            'servicio_tipo_aux' => $servicio_tipo_aux,
                            'precio' => ceil($proveedor->charge->total),
                            'comision' => null,
                            'total' => null,
                            'detalle' => $proveedor->estimated_date.' '.$proveedor->delivery_mode,
                            'api_1' => null,
                            'api_2' => null,
                            'api_3' => null,
                            'api_4' => null,
                            'api_5' => null,
                            'api_6' => $proveedor,
                        ];

                        $flag_esta = false;
                        for ($j=0; $j < count($resultadosET); $j++) { 
                            if(
                                $resultadosET[$j]->proveedor == $resul->proveedor &&
                                $resultadosET[$j]->servicio_tipo_aux == $resul->servicio_tipo_aux
                            ){
                                $flag_esta = true;
                                if($resultadosET[$j]->precio > $resul->precio){
                                    $resultadosET[$j] = $resul;
                                }
                            }
                        }

                        if(!$flag_esta){
                            array_push($resultadosET,$resul);
                        }
                        
                    
                    }
                }
            }
            
            return response()->json([
                'resultadosET'=>$resultadosET,
                'responseET'=>$responseET
            ], 200);
        }
        //pruebas
        else{
            return $responseET;
        }
    }

    public function quitarAcentos($cadena) {
        // Primero, reemplazamos los caracteres acentuados manualmente.
        $acentos = array(
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Ñ' => 'N', 'ñ' => 'n', 'Ü' => 'U', 'ü' => 'u'
        );
        $cadena = strtr($cadena, $acentos);

        // Luego, usamos iconv para eliminar cualquier otro carácter especial.
        $cadena = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cadena);
        return preg_replace('/[^A-Za-z0-9 ]/', '', $cadena);
    }

    public function testAcentos() {
        $cadena = $this->quitarAcentos('Canción número veintidós');

        return response()->json([
            'cadena'=>$cadena
        ], 200);
    }

    public function generatePdf(Request $request)
    {
        $base64_pdf = 'JVBERi0xLjQKMSAwIG9iago8PAovVHlwZSAvQ2F0YWxvZwovUGFnZXMgMyAwIFIKPj4KZW5kb2JqCjIgMCBvYmoKPDwKL1R5cGUgL091dGxpbmVzCi9Db3VudCAwCj4+CmVuZG9iagozIDAgb2JqCjw8Ci9UeXBlIC9QYWdlcwovQ291bnQgMQovS2lkcyBbMTggMCBSXQo+PgplbmRvYmoKNCAwIG9iagpbL1BERiAvVGV4dCAvSW1hZ2VCIC9JbWFnZUMgL0ltYWdlSV0KZW5kb2JqCjUgMCBvYmoKPDwKL1R5cGUgL0ZvbnQKL1N1YnR5cGUgL1R5cGUxCi9CYXNlRm9udCAvSGVsdmV0aWNhCi9FbmNvZGluZyAvTWFjUm9tYW5FbmNvZGluZwo+PgplbmRvYmoKNiAwIG9iago8PAovVHlwZSAvRm9udAovU3VidHlwZSAvVHlwZTEKL0Jhc2VGb250IC9IZWx2ZXRpY2EtQm9sZAovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjcgMCBvYmoKPDwKL1R5cGUgL0ZvbnQKL1N1YnR5cGUgL1R5cGUxCi9CYXNlRm9udCAvSGVsdmV0aWNhLU9ibGlxdWUKL0VuY29kaW5nIC9NYWNSb21hbkVuY29kaW5nCj4+CmVuZG9iago4IDAgb2JqCjw8Ci9UeXBlIC9Gb250Ci9TdWJ0eXBlIC9UeXBlMQovQmFzZUZvbnQgL0hlbHZldGljYS1Cb2xkT2JsaXF1ZQovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjkgMCBvYmoKPDwKL1R5cGUgL0ZvbnQKL1N1YnR5cGUgL1R5cGUxCi9CYXNlRm9udCAvQ291cmllcgovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjEwIDAgb2JqCjw8Ci9UeXBlIC9Gb250Ci9TdWJ0eXBlIC9UeXBlMQovQmFzZUZvbnQgL0NvdXJpZXItQm9sZAovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjExIDAgb2JqCjw8Ci9UeXBlIC9Gb250Ci9TdWJ0eXBlIC9UeXBlMQovQmFzZUZvbnQgL0NvdXJpZXItT2JsaXF1ZQovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjEyIDAgb2JqCjw8Ci9UeXBlIC9Gb250Ci9TdWJ0eXBlIC9UeXBlMQovQmFzZUZvbnQgL0NvdXJpZXItQm9sZE9ibGlxdWUKL0VuY29kaW5nIC9NYWNSb21hbkVuY29kaW5nCj4+CmVuZG9iagoxMyAwIG9iago8PAovVHlwZSAvRm9udAovU3VidHlwZSAvVHlwZTEKL0Jhc2VGb250IC9UaW1lcy1Sb21hbgovRW5jb2RpbmcgL01hY1JvbWFuRW5jb2RpbmcKPj4KZW5kb2JqCjE0IDAgb2JqCjw8Ci9UeXBlIC9Gb250Ci9TdWJ0eXBlIC9UeXBlMQovQmFzZUZvbnQgL1RpbWVzLUJvbGQKL0VuY29kaW5nIC9NYWNSb21hbkVuY29kaW5nCj4+CmVuZG9iagoxNSAwIG9iago8PAovVHlwZSAvRm9udAovU3VidHlwZSAvVHlwZTEKL0Jhc2VGb250IC9UaW1lcy1JdGFsaWMKL0VuY29kaW5nIC9NYWNSb21hbkVuY29kaW5nCj4+CmVuZG9iagoxNiAwIG9iago8PAovVHlwZSAvRm9udAovU3VidHlwZSAvVHlwZTEKL0Jhc2VGb250IC9UaW1lcy1Cb2xkSXRhbGljCi9FbmNvZGluZyAvTWFjUm9tYW5FbmNvZGluZwo+PgplbmRvYmoKMTcgMCBvYmogCjw8Ci9DcmVhdGlvbkRhdGUgKEQ6MjAwMykKL1Byb2R1Y2VyIChGZWRFeCBTZXJ2aWNlcykKL1RpdGxlIChGZWRFeCBTaGlwcGluZyBMYWJlbCkNL0NyZWF0b3IgKEZlZEV4IEN1c3RvbWVyIEF1dG9tYXRpb24pDS9BdXRob3IgKENMUyBWZXJzaW9uIDUxMjAxMzUpCj4+CmVuZG9iagoxOCAwIG9iago8PAovVHlwZSAvUGFnZQ0vUGFyZW50IDMgMCBSCi9SZXNvdXJjZXMgPDwgL1Byb2NTZXQgNCAwIFIgCiAvRm9udCA8PCAvRjEgNSAwIFIgCi9GMiA2IDAgUiAKL0YzIDcgMCBSIAovRjQgOCAwIFIgCi9GNSA5IDAgUiAKL0Y2IDEwIDAgUiAKL0Y3IDExIDAgUiAKL0Y4IDEyIDAgUiAKL0Y5IDEzIDAgUiAKL0YxMCAxNCAwIFIgCi9GMTEgMTUgMCBSIAovRjEyIDE2IDAgUiAKID4+Ci9YT2JqZWN0IDw8IC9GZWRFeEV4cHJlc3MgMjAgMCBSCi9FeHByZXNzRSAyMSAwIFIKL2JhcmNvZGUwIDIyIDAgUgo+Pgo+PgovTWVkaWFCb3ggWzAgMCAyODggNDMyXQovVHJpbUJveFswIDAgMjg4IDQzMl0KL0NvbnRlbnRzIDE5IDAgUgovUm90YXRlIDA+PgplbmRvYmoKMTkgMCBvYmoKPDwgL0xlbmd0aCAyNjQxCi9GaWx0ZXIgWy9BU0NJSTg1RGVjb2RlIC9GbGF0ZURlY29kZV0gCj4+CnN0cmVhbQpHYXQ9LjlsaDc0JyJ0V29yckgsSDhaRltZVFJkPG9cckErQVZHKWhNTVk7P3BcYTFbIjZSbzVhOjJNbnNeT0A3KVAsPSVkNlo8TyQ0RjI4LgpCSmZQZihjLDpCR1lCZ0opXU9DNzVtRkc+UXBGNlRmLS1Oc2BbUW5WbEkxT0FvdXBCRi4oVk4xTDRJI1U0S08va3Jjak0wYCpubykySzVuXQpQYDpjZStqTTBLZkEjISU9LztTRXJkLERfRD51T243S0ozbTZlNGRVKDNaIiY8UTpsX2dRKy9gZVRVUUgwNC9YSVMxVjByJERZci0wWEJrJApBJV5oZkklJVosRy9AUUFQYUVeTVBCL0VhTT9aOHUmPW5gXCo0YyVDVnE5Kl5GWWRuTz0zQyRnZ0QuOUIoZXJYPU5xO1lxRG1yZiojSGNPRwpnUU5OLyNzTWZTYDRZWXFVKmMnPjkpQ2QvR0AwMUBzNmY0OT4obkUtJGw/JTkoUDMwQ1ZhcTtAZys2UTlXVlE8R1dnZV5SPVsvbitqalgoagokcyNPZF1SM2dDKDIjZCRCaHU8ZkdeI3U6aWVZODFHWy1rMF8uST4jNmM7akcwdV9Ec0VJMTs1WztJYV1iRlRRVStmb0EoZzRNPiJhMVMwdApsMThDRkdSRGgrRSYkYDxTWDJxNjhFLlU4aytnYGowbzBBTGcjUlotP1JVa2lCZ1hZQUg0JjRJcWs9OiVSIUJaMmB0LTVbJGdSbThEaDdSbgpIK1NII2JGPlAmMzY6WzptMjNedVA5Q08lUy1BIi8pMDxhaUpEVTRlNDsxbT1ENTJtUnFJLXA4ajZiVV9CIV0iJzljci8/SDJrRDJDcmNHQwpyRkpBJVFacTFdYm5sa29HYSFAIlw2OkkqbkMtLTokKmZiSic3VyktWS4oSiVpSkAuTmBZXTZWcSg6Z21iRDRocGlrNC0sbigpdGdZQVkuNgpAKF0xZlMzOFklclNtY3JeL2p1QFF1YWBcSVU4RTtHXVRfME5lVUgnP2JSRiNRVUxaWW9rO0VuKTt1Mjg2OUJmVnFEZ0Y4Y05xLTAlUipmWgpOZWsuVk1JRHMjTURzUi0yNi1RSEIiWDRfbTMwRS1TKmI2VmVfIit0QUlpU1FcNjZPPVkuKSxPWEhsWSdgLFQ7KEtyZkFtJkYmWTRdR3AlUQo6UjluUD8qI1pMWzE2T2Y8SGZcWUduPkMhWVYrXT5hMiVjOU8wX3RTSUgzaFxQRGZBLUJUbFtTPSJFcy5HMiVJY2w8NVxvSShAaF5SdSYkagpcNk9lWEw6PCViQUFqLGZnVVN0c3I/ZFg8cDBJL1paOEotUlkjajBvIVhFT2stU0g5XmlFals6WVVBYlYnKy5sRG9KJXRRQCNcODYrXFNHRQopYzFrVyNcQmFzST5cO05dJSRiLjByJiRuSktSN0E8LSdQIVNAWWU2ZT9DKzUrPE10TkY5NXRGZHUyby5NalpSbztBS3QkT0Msb3JVcDg9WAorZk5EZyJQSSc4SjxERUJPJ0VIYCtJTCEwYlkmMDE4QjVGKTI2OCo5ZzJQVzBSTUtpaWQ6JTVuTWxDKjRBamBbQW5nJSddVFx0WCldSSlgNgppJlYkTUpbOydmKVAldWY6V29fRlNSVVNkbzM0TkIsOkstJURENlktPjlCXmQ1QWcnOTsmWElpPUoqJlclbChPT2pSSWsjM0ImT2ZgcTlaLwpBZnRIKF1TPDpBMWBUcCpmLXVMXGM1LHFEcGo2W0pXLnN1SSVqSiR1SEQ0XGNHWnJScUAhdUpjUHBEIm9NNFJeL1IyL2A9cVY0LixfNT5oXwpIXS9dUFMhSilQbDRdPiQ4MDFPQychc0trZT9ELSM3SEJhc2hTQ0w/VyJEOjE9SikzU1hERTNCWjA6O0REJDgzKGVuNmhIXSVLay5UTFVCXQpNT3VjLWNZMjxyVDQzW28uSSo0ZCRKJTNWLkgtVT1PdUwsOkJKbGtlOUlhcWNWa1FfJSdMS1xAQzA3K1VOL2trN1hFRWFoOy1eTmk8NEw2TAooZ0Y7WkFWVkdhTF1USDg9LFxmWEM6dEUjPzVjIWpKYTQkcmBFYic5UUlcPmc5Mkw/Lj5UcWY5UlRAP0QkRycoTTldLnNFS1kjSlQhXTYyawpQTSE8VTw5JCNQQS4vQi1yM1crOGYvWSZwIzBFO2giYnVmTFRGMDoiI2RuJTU+KS1EaHAyPWZCJEokI3NOUGNDLFtgWDxGTGI+cUknUF5uQQpIdCcnZGRudCotVS4tXSleaWQzaU1TRk8oX0ZBI1csL0gpPWVbU3BPU0BfIzFBPFgjRjBkaW8rK105O0dYYGs5SjtDaE9sXDUjP0hRTiE+aApKPStkSyhpKjVITjJ0XCovMSdGYipDVk5sTGpjPj9SX1goQkZnKi9dVks7LUguYWRoUSlWPTYqLjAhYyknXDRCUmRyTCdKZWdpJ1c7VTN0IwpDMkAoYVkoQ2VCIVU7bmtDOC1tIWRDNUY+SnAjP2NAWDZGLGNkIkU+cCdJWnJLXXBqUkgjTjNoYmNpN2VgY1tfRD5XSHMkVzZbVzdOYHAxIgptc0pSTl5nPSsmJ08qI3VKb3ItdUJJX3QiKSJbZio+VSpgU2ktR1FIbl5LaFQrPmdNOk5bZS40XUhKalFxP0BtdVpgV0FpTEB0P0IpKHRAWwpkWUxARERYPGkhPmM2LG5QXVZ0WCQpVSJxQ0MkcVtdbjEmXEU8cS9gZGRqZ1JlW0lMUCNFcklhQSRXRCI5S2RzbVM7XT1YakApRj1Tck9tcwo6MGxuKyJoRSdVN0M0bGlEZC1PUmojUzQrYFkqZUhINWFrQ2F1UC91Y0giVVlsNEFUVVdKUE43V0ghQE5SVHBcTzxdIy1OLUZSczMiS3AzbQpOLFlFRyQ4ZlFJZzhHYWZGJEFxYEdTQzlOcjI4WHEncylKKTsiYHI2Li5HYy9iZ0AmRSRMOU87VnQtTzNcPHU/ZFUtU3J1TTkyKSw/NV0oXgo2KlIyWD9kIk5RU2ZPdTNZNyhuSj8pWjRiZ2BHQFNvVDIqaTdDbmtpKzRnMmQzL11WQSstSF49SVBbL1VDV0s6VytHJUApMTtyIWs+ND8+NwpWN1QnTUhfc2VjLypELEM9XTg7USduYHRtTz1aJEFMSEBfQzJoKEFyOilHZnJNTUJvKDooZXRKZmc/dS0jRTxWPjxtUnRTWD81YWNVM08wagpdWUBNIVk/MGNgVVFBaHFNWD00RSciZUJmIiJFPkJrPy9aPjA/Qmsub0Y7Z0lJSydvLTVRJWJcQStAU21UMEUySFMlQUVAcDohRyVHdDQwTQo4UlhNXT0zcVRBOlRZPV83ZVRELSRUJjZHMVlJZSRFP0lrcjghJ0puQiVoV3JtMDw6J1k7KyNTQC89dCNrRTpSX0JebW1CcnAtMkteQW4iYQomJVtrai9CM2tpTSczOVRwRCc9OENxKWlTOiQ4ZHQ9RGUnL3FwJzZeIzlpXS4oQn4+CmVuZHN0cmVhbQplbmRvYmoKMjAgMCBvYmoKPDwgL1R5cGUgL1hPYmplY3QKL1N1YnR5cGUgL0ltYWdlCi9XaWR0aCAxMTgKL0hlaWdodCA0OQovQ29sb3JTcGFjZSAvRGV2aWNlR3JheQovQml0c1BlckNvbXBvbmVudCA4Ci9MZW5ndGggNDYxCi9GaWx0ZXIgWy9BU0NJSTg1RGVjb2RlIC9GbGF0ZURlY29kZV0KPj5zdHJlYW0KR2IiL2VKSV1SPyNYblhrVDZBPlhLbkRiV0IiTVpFYWpQcGQ0XScoXkBSbHQia0IiUzAkZiU/PW09NEM7Oy4kTihqUmNZUiVzZCZsOSRPdF4KKSY3PUwoNy1lcXFlQC4oL1NDOTg0LWZMWGVMWjVxY1o1bEFFQjU1PjNAMD1rIjtSaDJoQmNRTDMmSj81b1tjSDBiU0ZOXjw7O0A0MVNZOW0KYyJaST1ZbCNjNClgXyJZbG1OMyUuQS5sTlNgVmUvWTwlPy43KCgpLy5kQls7ayFKWyUnJURKXEk/K2E3OjVvTmtZXHFFUz4zPEk1YlptKEkKJWQ8QEIpOERidDNwS0djbGJRazEnaVpWczdOTTBcbyZSKnFVPmdIdS1GckNraDxrSEZHKlwkTT1fc1YvLSRcSkY6ZS8/PmZYQStDQ21wRGUKZFNQNkdjdSxcWCdBTD1hNUpDWzQ2Ry5ocDI9VTRlXiRlb1xRI2IqbTdDOCQtSkEoY1o/WWAnQzs2SnBIZVBsXCRIRUMhdV4qUWErNmdFTWsKW2ZFVipiLiM+cHI+LVdTZiM+aCZXP3Vra1RzaFlgPS9YLjY2QSo7YmlzL2RnQFFYWHNyOG07fj4KZW5kc3RyZWFtCmVuZG9iagoyMSAwIG9iago8PCAvVHlwZSAvWE9iamVjdAovU3VidHlwZSAvSW1hZ2UKL1dpZHRoIDU0Ci9IZWlnaHQgNTQKL0NvbG9yU3BhY2UgL0RldmljZUdyYXkKL0JpdHNQZXJDb21wb25lbnQgOAovTGVuZ3RoIDc3Ci9GaWx0ZXIgWy9BU0NJSTg1RGVjb2RlIC9GbGF0ZURlY29kZV0KPj5zdHJlYW0KR2IiMEpkMFRkcSRqNG9GXlUsIkhUczlFSUU7MEFULF9FKkxaJW9AN0psNVY7SCdDcz1UcnFEYUguNEJmI2M0T1ZUOyhkI2Y8R0U5fj4KZW5kc3RyZWFtCmVuZG9iagoyMiAwIG9iago8PCAvVHlwZSAvWE9iamVjdAovU3VidHlwZSAvSW1hZ2UKL1dpZHRoIDI5NAovSGVpZ2h0IDcwCi9Db2xvclNwYWNlIC9EZXZpY2VHcmF5Ci9CaXRzUGVyQ29tcG9uZW50IDgKL0xlbmd0aCAxNDA3Ci9GaWx0ZXIgWy9BU0NJSTg1RGVjb2RlIC9GbGF0ZURlY29kZV0KPj5zdHJlYW0KR2IiL2NkO24iciRqNj4qNUt1ckRfdWFzM1BHXWdXVFxLPFo4TC9qdWMwaTo9Zz9bbSRGN25rRms8XzpacjpKJCVdbCgiV21lLDsrUyRsZXAKMUg8W05KTFhgYiw4NUkpLiReQV1oTmJgKkNCVSEoOV5TOV1mMDYiRmFsKjshWz9SISpZPlZCVix1S1hVZDBtZVsuKjdWVC1ybnBkRGoiazsKckAhKnE3RGBcJ0xlVUhmM3JPQlVKalAoZG5fW2UpL1olM2QlKjJkOFY8KG9JKUJfTD47OmRXLDRPcSI1MkZpWz9qPjRHTEYwSCNeTCEhcUoKbkBlSiZoNS5LQ0RHcmxOSFw0IS8ycTpiYFlEa1I2RSpTWTsoImQkOzBOP28hKGUnRlg0PCcjN2VINDRGP24pJi5WMGZTNlFJODJvO05tRkYKbCRJLyI5KEtxLkFYIltiTStoP2VQIk9EIUBwMGoxQmlkPSVaNyNPcjsvKThcMihZVCNGSWEkY3IlMiFxTjhRJzNFOj02NjcvRiRbO2VzIlQKbG1Sa3JiKClZUVJLc0BHPTYsMj9gYyhgbD1NK0UtPiJcTjtPXVI6PWBoZWM2Pi1PMkQ7ZjYyOy1IbVs9TkpjbSpsJnVaOzsicUZqX2FJJFIKMT1dPGdWNmxLVDtZb3Q/Y0wtN1dAaUMjODQpKFxFUVMvXWxPbE4pKkY/RTk9SjA9JUhEPzFAPDgnPStiKzdYY0w9QHU2Ti03LUJMRCZjPHEKJEczPDdCdTFLZDhYJDoqW3UyYyhaSE8xKDtmOz8pWWdFdCwxcGFHKlU8QzVeYWZTYD05QmRLRHI+X01zQmFxNjJfb2FOV0ZiVSlxJ25dNEUKOW5sb3ByJDcmXGltN1VnXCwuLEBkMDBLQT1AdTZOLCxMO15TRVNuaT0iTG4kVyU3WSNRTihbZiZCVVNBUnRTMjEiaUdmXU5UTkAhYj8+MXUKV0QlJ1Q5NSxoXFY/RSYzS0FeT1MoQytDWTYzOTRFNFtAR0xaOG8zSDZxZHJjS29GTlpVLjpYMzszbXVEYTBCSVA7SGNdRS41X0BFXjhDWjgKIUhENVVdLT5iXklPNldVIzZGRE9TVCo3Q04rJi5aZS85MSlsUUpRcltyLnNKOGtcQ2ktJ3JAXTkjSD5Fa1JlTUpQYGc0NlgiXTdYblBScEcKbDE2aWc6Y2tadWozJFRGNVI8OUM6c1ZqVjAzciQ5L1ohZllFWChVJ25KSE5rI1ZOQkM1VjVdajNTMkY9VFtaXnFMcDE/UjAlVkRCIzhQLCYKblwnI2I5LS1gPy46Jl0qL3Nscm1vYz9yKllPSUY2OyhDPE80TDoqbWIjZj4kTTpGI145P0MrKmNBPDRAVk5KKFVAPWlxUmNEQG40WSNDTCEKV1FfKUo9WWlyZmJtJDctQz5ETi8zPC4qUDRZTlkub0pgI1VrLilXYDlKIW8lYycwJi9OITVyJzUuP210Tk4vYUxkT21uXlkxKypZKz8nV2YKcl1wZVNYPkc6PFBhOWEpOm0ua1hQU1ldbypzdGtOaz1HdUJIMV0wbU86XGIvQWAibk0tKmVaZjs2Q2Emb0ElX2FVSURAal1UZWAxSTdlJjYKbjJLS0BfTSdRZyZaSG9CU2dSNDVLYnRBVEJFOUEhbG9LN0A6ZChvT1NBMiFMZj1BSldRSThLIiZzaCgqXzonRyhKOyZRU0xYbHQ1KllxPmAKOz1rKSJWWjwqT0FFWiU8S1RmOy5rS0NsIzhVQFkrUUk5bkppTiJOSUtoOTQ1T3FgXkEmZigsNVctNlRUaCMpPVwtLlRBWiI2OlFhXzpISiwKLShfLmNQcls+SVY1PGdSUGtPdExxP01MPVtYOH4+CmVuZHN0cmVhbQplbmRvYmoKeHJlZgowIDIzCjAwMDAwMDAwMDAgNjU1MzUgZiAKMDAwMDAwMDAwOSAwMDAwMCBuIAowMDAwMDAwMDU4IDAwMDAwIG4gCjAwMDAwMDAxMDQgMDAwMDAgbiAKMDAwMDAwMDE2MiAwMDAwMCBuIAowMDAwMDAwMjE0IDAwMDAwIG4gCjAwMDAwMDAzMTIgMDAwMDAgbiAKMDAwMDAwMDQxNSAwMDAwMCBuIAowMDAwMDAwNTIxIDAwMDAwIG4gCjAwMDAwMDA2MzEgMDAwMDAgbiAKMDAwMDAwMDcyNyAwMDAwMCBuIAowMDAwMDAwODI5IDAwMDAwIG4gCjAwMDAwMDA5MzQgMDAwMDAgbiAKMDAwMDAwMTA0MyAwMDAwMCBuIAowMDAwMDAxMTQ0IDAwMDAwIG4gCjAwMDAwMDEyNDQgMDAwMDAgbiAKMDAwMDAwMTM0NiAwMDAwMCBuIAowMDAwMDAxNDUyIDAwMDAwIG4gCjAwMDAwMDE2MjIgMDAwMDAgbiAKMDAwMDAwMjAwMSAwMDAwMCBuIAowMDAwMDA0NzM0IDAwMDAwIG4gCjAwMDAwMDUzODEgMDAwMDAgbiAKMDAwMDAwNTY0MiAwMDAwMCBuIAp0cmFpbGVyCjw8Ci9JbmZvIDE3IDAgUgovU2l6ZSAyMwovUm9vdCAxIDAgUgo+PgpzdGFydHhyZWYKNzIzNgolJUVPRgo=';

        // Obtener la cadena Base64 desde la solicitud
        //$base64_pdf = $request->input('base64_pdf'); // Asegúrate de cambiar 'base64_pdf' por el nombre correcto del campo en tu formulario

        // Decodificar la cadena Base64
        $pdf_content = base64_decode($base64_pdf);

        // Nombre del archivo PDF que se va a generar
        $filename = 'documento.pdf';

        // // Guardar los datos decodificados en un archivo temporal de Laravel
        // $temp_file = tempnam(sys_get_temp_dir(), 'pdf');
        // file_put_contents($temp_file, $pdf_content);

        // // Enviar el archivo PDF como respuesta HTTP
        // return response()->download($temp_file, $filename)->deleteFileAfterSend(true);

        // Genera un nombre de archivo único
        $nombreArchivo = 'pdf_' . uniqid() . '.pdf';

        // Guarda el PDF en la carpeta "public" del directorio raíz
        Storage::disk('public_root')->put('pdfs/guias/'.$nombreArchivo, $pdf_content);

        // Obtiene la URL del archivo guardado
        $url = asset('pdfs/guias/' . $nombreArchivo);

        return $url;
    }

    public function cotizarCM1()
    {

        $O_zipCode = "91919";
        $O_colonyName = "Reforma";
        $O_state = "Veracruz de Ignacio de la Llave";

        $D_zipCode = "64340";
        $D_colonyName = "Cumbres Elite Sector Villas";
        $D_state = "Nuevo León";

        $TipoPaquete = "Caja";
        $weight = 30;
        $longShip = 11;
        $widthShip = 11;
        $highShip = 11;

        $responseCM = $this->_cotizarCM(
            $O_zipCode,
            $O_colonyName,
            $O_state,

            $D_zipCode,
            $D_colonyName,
            $D_state,

            $TipoPaquete,
            $weight,
            $longShip,
            $widthShip,
            $highShip
        );

        if ($responseCM['status'] == 200) {

            return response()->json([
                //'resultadosCM'=>$resultadosCM,
                'responseCM'=>$responseCM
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

    public function cotizarCM(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $resultadosCM = [];

        $responseCM = $this->_cotizarCM(
            $remitente->cp,
            $remitente->colonia,
            $remitente->estado,

            $destino->cp,
            $destino->colonia,
            $destino->estado,

            $paquete->tipo,
            $paquete->peso_vol,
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
                ];

                array_push($resultadosCM,$resul);
                
            }

            return response()->json([
                'resultadosCM'=>$resultadosCM,
                'responseCM'=>$responseCM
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

    public function ordenarCM(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $servicio = \App\Servicio::find(1055);
        if(count($servicio)==0){
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        $servicio->api_7 = json_decode($servicio->api_7);

        $resultadosCM = [];

        $responseCM = $this->_ordenarCM(
            $servicio->api_7->id,

            $remitente->nombre.' '.$remitente->apellido,
            $remitente->empresa,
            $remitente->telefono,
            $remitente->estado,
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
            $destino->estado,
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


            return response()->json([
                'responseCM'=>$responseCM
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

    public function imprimirCM()
    {

        $responseCM = $this->_imprimirCM(
            "516167540621"
        );

        if ($responseCM['status'] == 200) {

            return response()->json([
                'responseCM'=>$responseCM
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

    public function rastrearCM(Request $request)
    {

        $Status = '';
        $TrackingData = [];

        $responseCM = $this->_rastrearCM(
            $request->input('guia')
        );

        if ($responseCM['status'] == 200) {

            // return response()->json([
            //     'responseCM'=>$responseCM['cargomart']
            // ], 200);

            // Suponiendo que la respuesta de la API está en esta variable
            //$response = 'Resultado([{"fecha":" 21 De Mayo Del 2024","hora":"10:47","sucursal":"Nuevo Laredo","status":"DocumentaciÃ³n De Servicios Web POR Mastiff Group S.A De C.V","eventoId":"SWB","eventoDescripcion":"null","eventoImagen":null,"sucursalOrigen":"NLD01","promesa":null,"ciudadDestino":"Privanzas, Veracruz, Mexico","ciudadEvento":"Nuevo Laredo, Tamaulipas, Mexico","guia":"","rastreo":"9211189358100","referencia":"123456789","tipoEntrega":null,"fechahora":1716310049000,"sucursalDestino":null}])';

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
                            $guia = $item['guia'];
                            $rastreo = $item['rastreo'];
                            $referencia = $item['referencia'];
                            $tipoEntrega = $item['tipoEntrega'];
                            $fechahora = $item['fechahora'];
                            $sucursalDestino = $item['sucursalDestino'];

                            // Aquí puedes hacer lo que necesites con los datos
                            // echo "Fecha: $fecha\n";
                            // echo "Hora: $hora\n";
                            // echo "Sucursal: $sucursal\n";
                            // echo "Status: $status\n";
                            // Y así sucesivamente...

                            $resul = (object) [
                                'fecha' => $fecha,
                                'lugar' => $sucursal,
                                'descripcion' => $status
                            ];
            
                            array_push($TrackingData,$resul);

                            $Status = $status;
                        }

                        return response()->json([
                            'message'=>'',
                            'detalle'=>'',
                            'flag_rastreo'=>true,
                            'Status'=>$Status,
                            'TrackingData'=>$TrackingData
                        ], 200);

                    } else {
                        //echo "La respuesta JSON está vacía.\n";

                        return response()->json([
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
    }

    public function loginMan()
    {

        $responseMan = $this->_loginMan();

        return response()->json([
            'responseMan'=>$responseMan
        ], 200);

        if ($responseMan['status'] == 200) {

            return response()->json([
                'responseMan'=>$responseMan
            ], 200);

        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseMan['error'],
                'responseMan'=>$responseMan
            ], 500);
        }
    }

    public function cotizarMan()
    {

        $O_zip_code = "91919";
        $D_zip_code = "64340";

        $height = 30;
        $length = 30;
        $width = 30;
        $weight = 5;

        $responseMan = $this->_cotizarManRender(
            $O_zip_code,
            $D_zip_code,
            $height,
            $length,
            $width,
            $weight
        );

        if ($responseMan['status'] == 200) {

            return response()->json([
                //'resultadosMan'=>$resultadosMan,
                'responseMan'=>$responseMan
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseMan['error'],
                'responseMan'=>$responseMan
            ], 500);
        }
    }

    public function cotizarMan1(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $proveedoresMan = [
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

        $responseMan = $this->_cotizarMan(
            $remitente->cp,
            $destino->cp,
            $paquete->alto,
            $paquete->largo,
            $paquete->ancho,
            $paquete->peso_masa
            
        );

        return response()->json([
            'responseMan'=>$responseMan
        ], 200);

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
                        'api_8' => $proveedor,
                    ];

                    
                    array_push($resultadosMan,$resul);
                    
                    
                
                }
                
            }
            
            return response()->json([
                'resultadosMan'=>$resultadosMan,
                'responseMan'=>$responseMan
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseMan['error'],
                'responseMan'=>$responseMan
            ], 500);
        }
    }

    public function ordenarMan(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $servicio = \App\Servicio::find(1265);
        if(count($servicio)==0){
            return response()->json(['error'=>'Servicio no encontrado'], 500);
        }

        $servicio->api_8 = json_decode($servicio->api_8);

        $resultadosMan = [];

        $responseMan = $this->_ordenarMan(
            
            $remitente->nombre.' '.$remitente->apellido,
            $remitente->calle,
            $remitente->colonia,
            $remitente->num_exterior,
            $remitente->ciudad,
            $remitente->estado,
            $remitente->telefono,
            $remitente->referencia,
            
            $destino->nombre.' '.$remitente->apellido,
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

        if ($responseMan['status'] == 200) {

            return response()->json([
                'responseMan'=>$responseMan
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseMan['error'],
                'responseMan'=>$responseMan
            ], 500);
        }
    }

    public function diagnoseManuableConnection() {
        $host = 'ec2-34-209-178-62.us-west-2.compute.amazonaws.com';
        $port = 4000;
        $timeout = 10;
        
        $results = [];
        
        // Test 1: DNS Resolution
        $results['dns'] = [
            'test' => 'DNS Resolution',
            'result' => false,
            'details' => ''
        ];
        
        $ip = gethostbyname($host);
        if ($ip !== $host) {
            $results['dns']['result'] = true;
            $results['dns']['details'] = "DNS resolved to: " . $ip;
        } else {
            $results['dns']['details'] = "DNS resolution failed";
        }
        
        // Test 2: Socket Connection
        $results['socket'] = [
            'test' => 'Socket Connection',
            'result' => false,
            'details' => ''
        ];
        
        $sock = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if ($sock) {
            $results['socket']['result'] = true;
            $results['socket']['details'] = "Connection successful";
            fclose($sock);
        } else {
            $results['socket']['details'] = "Error ($errno): $errstr";
        }
        
        // Test 3: cURL Test with different ports
        $testPorts = [4000, 443, 80];
        $results['curl_tests'] = [];
        
        foreach ($testPorts as $testPort) {
            $ch = curl_init();
            $url = ($testPort == 443 ? 'https://' : 'http://') . $host . ':' . $testPort;
            
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            
            $response = curl_exec($ch);
            $error = curl_error($ch);
            $info = curl_getinfo($ch);
            
            $results['curl_tests'][$testPort] = [
                'test' => "cURL Test Port $testPort",
                'result' => $response !== false,
                'details' => $error ? $error : "Connection attempt completed. HTTP Code: " . $info['http_code'],
                'connect_time' => $info['connect_time'],
                'total_time' => $info['total_time']
            ];
            
            curl_close($ch);
        }
        
        // return $results;

        return response()->json($results);
    }

    public function getGuia($guia_id){
        
        $guia = \App\Guia::
            with('remitente')
            ->with('destino')
            ->with('paquete')
            ->with('usuario')
            ->find($guia_id);

        if(!$guia){
            return response()->json([
                'error'=>'Guía no encontrada'
            ], 404);
        }

    
        // return response()->json([
        //     'guia'=>$guia
        // ], 200);

        if($guia->api == 5){

            $guia->pdf = "debug";

            $servicio = json_decode($guia->api_5);

            $responseTK = $this->_getResponseOrdenarTK(

                $servicio->TipoTarifa,

                $guia->remitente->nombre.' '.$guia->remitente->apellido,
                $guia->remitente->empresa,
                $guia->remitente->telefono,
                $guia->remitente->estado_code,
                $guia->remitente->ciudad,
                $guia->remitente->colonia,
                $guia->remitente->cp,
                $guia->remitente->calle,
                $guia->remitente->num_interior,
                $guia->remitente->num_exterior,
                $guia->remitente->referencia,

                $guia->destino->nombre.' '.$guia->destino->apellido,
                $guia->destino->empresa,
                $guia->destino->telefono,
                $guia->destino->estado_code,
                $guia->destino->ciudad,
                $guia->destino->colonia,
                $guia->destino->cp,
                $guia->destino->calle,
                $guia->destino->num_interior,
                $guia->destino->num_exterior,
                $guia->destino->referencia,

                $guia->paquete->tipo,
                $guia->paquete->descripcion,
                $guia->paquete->largo,
                $guia->paquete->alto,
                $guia->paquete->ancho,
                $guia->paquete->peso,
                $guia->paquete->recoleccion
            );

            return response()->json([
                'responseTK'=>json_decode($responseTK)
            ], 200);

        }

        return response()->json([
            'message'=>'La guía no fue procesada con Teiker',
            'guia'=>$guia
        ], 200);
    }

    public function agregarImagenAPDF(Request $request)
    {
        // Validar las URLs recibidas
        // $validator = Validator::make($request->all(), [
        //     'pdf_url' => 'required|url',
        //     'image_url' => 'required|url',
        // ]);

        // if ($validator->fails()) {
        //     return response()->json(['errors' => $validator->errors()], 422);
        // }

        // Obtener la URL del PDF
        $pdfUrl = $request->input('pdf_url');
        $api = $request->input('api');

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
                }else{
                    $pdf->Image($imagePath, $size['width'] - 25, 7, 18); // Ajustar coordenadas y tamaño
                }
                
            }
        }

        // Guardar el archivo modificado
        $pdf->Output('F', $outputPath);
    }

    public function cotizarP2G2()
    {

        $zip_from = "44100";
        $zip_to = "64000";
        $to_neighbornhood = "San Juan Zapotla";

        $weight = 3;
        $height = 10;
        $width = 10;
        $length = 10;
        $type_of = "Caja";

        $responseP2G = $this->_cotizarP2G(
            $zip_from,
            $zip_to,
            $to_neighbornhood,
            $weight,
            $height,
            $width,
            $length,
            $type_of
        );

        if ($responseP2G['status'] == 200) {

            return response()->json([
                //'resultadosP2G'=>$resultadosP2G,
                'responseP2G'=>$responseP2G
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseP2G['error'],
                'responseP2G'=>$responseP2G
            ], 500);
        }
    }

    public function cotizarP2G(Request $request)
    {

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

        // if($cotizacion->estado != 3){
        //     return response()->json(['error'=>'Flujo inválido'], 500);
        // }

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

        $paqueteria_tipo = 1;
        if($paquete->tipo == 'Sobre' || $paquete->tipo == 'Caja'){
            $paqueteria_tipo = 1;
        }else if($paquete->tipo == 'Tarima'){
            $paqueteria_tipo = 2;
        }

        //pak2go
        // $paqueteria=\App\Paqueteria::where('usuario_id',$padre->id)
        $paqueteria=\App\Paqueteria::where('usuario_id',4)
            ->where('tipo',$paqueteria_tipo)
            ->where('api',4) //pak2go
            ->first();

        $responseP2G = null;
        $resultadosP2G = [];

        if( 
            $paqueteria && 
            (
                $paqueteria->Estafeta == 1 || 
                $paqueteria->PaqueteExpress == 1 || 
                $paqueteria->DHL == 1 
            )
        ){

            $proveedoresP2G = [
                [
                    'ESTAFETA',
                    'Estafeta',
                ],
                [
                    'PAQUETEXPRESS',
                    'PaqueteExpress',
                ],
                [
                    'DHL',
                    'DHL',
                ],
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
                        $servicio_tipo_aux = "estandar";
                    }else if(
                        strstr($service_level_name, 'express') ||
                        strstr($service_level_code, 'express')
                    ){
                        $servicio_tipo_aux = "express";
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
                    }else if($proveedor_nom == 'PaqueteExpress' && $paqueteria->PaqueteExpress == 1){
                        $paqueteria_flag = true;
                    }else if($proveedor_nom == 'DHL' && $paqueteria->DHL == 1){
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
            //pruebas
            else{
                return response()->json([
                    'error'=>$responseP2G['error'],
                    'responseP2G'=>$responseP2G
                ], 500);
            }

        }

        return response()->json([
            'resultadosP2G'=>$resultadosP2G,
            'responseP2G'=>$responseP2G
        ], 200);
    }

    public function envioP2G()
    {
        // Datos del remitente
        $from_province = "Ciudad de México";
        $from_city = "Azcapotzalco";
        $from_name = "Jose Fernando";
        $from_zip = "44100";
        $from_country = "MX";
        $from_address1 = "Av. Principal #234";
        $from_company = "Pak2go";
        $from_address2 = "Centro";
        $from_phone = "5555555555";
        $from_email = "Pak2go@email.com";
        $from_rfc = "ABCD900627RCM";

        // Datos del destinatario
        $to_deliver_type = "address";
        $to_province = "Jalisco";
        $to_city = "Guadalajara";
        $to_name = "Jorge Fernández";
        $to_zip = "64000";
        $to_country = "MX";
        $to_address1 = "Av. Lázaro Cárdenas #234";
        $to_company = "to_company";
        $to_address2 = "Americana";
        $to_phone = "5555555555";
        $to_email = "ejemplo@Pak2go.com";
        $to_rfc = "ABCD900627RCM";
        $to_reference = "Frente a tienda de abarrotes";

        // Datos del paquete
        $parcel_weight = 3;
        $parcel_distance_unit = "CM";
        $parcel_mass_unit = "KG";
        $parcel_height = 10;
        $parcel_width = 10;
        $parcel_length = 10;
        $parcel_contents = "contenido del paquete";
        $parcel_product_code_sat = "50171832";
        $parcel_type_of = "Caja";

        // Datos de referencia de ecommerce
        $ecommerce_source = "shopify";
        $ecommerce_order_id = "57399";

        // Llamada a la función que envía
        $responseP2G = $this->_envioP2G(
            $from_province,
            $from_city,
            $from_name,
            $from_zip,
            $from_address1,
            $from_company,
            $from_address2,
            $from_phone,
            $from_rfc,

            $parcel_weight,
            $parcel_height,
            $parcel_width,
            $parcel_length,
            $parcel_contents,
            $parcel_product_code_sat,
            $parcel_type_of,
            
            $to_province,
            $to_city,
            $to_name,
            $to_zip,
            $to_address1,
            $to_company,
            $to_address2,
            $to_phone,
            $to_rfc,
            $to_reference
        );

        // Respuesta según resultado
        if ($responseP2G['status'] == 200) {
            return response()->json([
                'responseP2G' => $responseP2G
            ], 200);
        } else {
            return response()->json([
                'error' => $responseP2G['error'],
                'responseP2G' => $responseP2G
            ], 500);
        }
    }

    public function ordenarP2G()
    {

        $rate_id = "436540";

        $responseP2G = $this->_ordenarP2G(
            $rate_id
        );

        if ($responseP2G['status'] == 200) {

            return response()->json([
                //'resultadosP2G'=>$resultadosP2G,
                'responseP2G'=>$responseP2G
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseP2G['error'],
                'responseP2G'=>$responseP2G
            ], 500);
        }
    }

    public function cancelarP2G()
    {

        $tracking_number = "0018606738655580139172";

        $responseP2G = $this->_cancelarP2G(
            $tracking_number
        );

        if ($responseP2G['status'] == 200) {

            return response()->json([
                //'resultadosP2G'=>$resultadosP2G,
                'responseP2G'=>$responseP2G
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseP2G['error'],
                'responseP2G'=>$responseP2G
            ], 500);
        }
    }

    public function rastrearP2G()
    {

        $tracking_number = "0018606738655580139172";

        $responseP2G = $this->_rastrearP2G(
            $tracking_number
        );

        if ($responseP2G['status'] == 200) {

            return response()->json([
                //'resultadosP2G'=>$resultadosP2G,
                'responseP2G'=>$responseP2G
            ], 200);
        }
        //pruebas
        else{
            return response()->json([
                'error'=>$responseP2G['error'],
                'responseP2G'=>$responseP2G
            ], 500);
        }
    }


}
