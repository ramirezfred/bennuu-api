<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\ApiEnvioExpressTrait;
use App\Http\Traits\ApiEnviosPerrosTrait;
use App\Http\Traits\ApiMiEnvioTrait;
use App\Http\Traits\ApiEmissaryTrait;
use App\Http\Traits\ConfigGuiasTrait;
use App\Http\Traits\UtilitiesTrait;

use App\Http\Traits\ApiTeikerTrait;
use App\Http\Traits\ApiEnviaTodoTrait;
use App\Http\Traits\ApiCargoMartTrait;
use App\Http\Traits\ApiManuableTrait;
use App\Http\Traits\ApiPak2GoTrait;

class CotizadorGenericoController extends Controller
{

    use ApiEnvioExpressTrait;
    use ApiEnviosPerrosTrait;
    use ApiMiEnvioTrait;
    use ApiEmissaryTrait;
    use ConfigGuiasTrait;
    use UtilitiesTrait;

    use ApiTeikerTrait;
    use ApiEnviaTodoTrait;
    use ApiCargoMartTrait;
    use ApiManuableTrait;
    use ApiPak2GoTrait;
    

    public function getCodigoPostal($cp)
    {
        $obj = \App\Cfdi40CodigoPostal::find($cp);

        if(!$obj){
            return response()->json(['error'=>'Código Postal no disponible en el catálogo.'],404);
        }

        return response()->json(['cp'=>$obj], 200);
    }

    public function zipcodes(Request $request, $code)
    {
        $responseME = $this->_zipcodesME($request->input('country'),$code);

        //dd($responseME);

        if ($responseME['status'] == 200) {
            return response()->json(['mi_envio'=>$responseME['mi_envio']], 200);
        }else{
            return response()->json([
                'error'=>$responseME['error'],
                'mi_envio'=>$responseME['mi_envio']
            ], 409);
        }
    }

    public function cotizarModoGenerico(Request $request)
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

        //Cargar el padre
        $padre = null;
        if($usuario->padre_id){
            $padre = \App\User::find($usuario->padre_id);
        }else{
            $padre = $usuario;
        }

        $paqueteria_tipo = 1;
        if($request->input('type') == 'Sobre' || $request->input('type') == 'Caja'){
            $paqueteria_tipo = 1;
        }else if($request->input('type') == 'Tarima'){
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
                $request->input('cpR'),

                $request->input('cpD'),

                $request->input('type'),
                'Cotizacion', //Descripcion
                $request->input('largo'),
                $request->input('alto'),
                $request->input('ancho'),
                $request->input('peso')
                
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

            $remitente_flag = false;
            $remitente_colonia = null;
            $remitente_ciudad = null;
            $remitente_estado = null;
            $remitente_estado_code = null;

            $destino_flag = false;
            $destino_colonia = null;
            $destino_ciudad = null;
            $destino_estado = null;
            $destino_estado_code = null;

            $responseME1 = $this->_zipcodesME('MX',$request->input('cpR'));
            if ($responseME1['status'] == 200) {
                $remitente_flag = true;
                $remitente_colonia = $responseME1['mi_envio']->neighborhood;
                $remitente_ciudad = $responseME1['mi_envio']->municipality;
                $remitente_estado = $responseME1['mi_envio']->state->name;
                $remitente_estado_code = $responseME1['mi_envio']->state->code;

                $responseME2 = $this->_zipcodesME('MX',$request->input('cpD'));
                if ($responseME2['status'] == 200) {
                    $destino_flag = true;
                    $destino_colonia = $responseME2['mi_envio']->neighborhood;
                    $destino_ciudad = $responseME2['mi_envio']->municipality;
                    $destino_estado = $responseME2['mi_envio']->state->name;
                    $destino_estado_code = $responseME2['mi_envio']->state->code;
                }
            }

            if($remitente_flag && $destino_flag){

                $peso_masa = intval($request->input('peso'));
                $peso_volumetrico = 0;
                $peso_cotizar = 0;

                $peso_volumetrico = (intval($request->input('largo')) * intval($request->input('ancho')) * intval($request->input('alto'))) / 5000;
                $peso_volumetrico = ceil($peso_volumetrico);

                if ($peso_masa >= $peso_volumetrico) {
                    $peso_cotizar = $peso_masa;
                }else{
                    $peso_cotizar = $peso_volumetrico;
                }

                $responseCM = $this->_cotizarCM(

                    $request->input('cpR'),
                    $remitente_colonia,
                    $remitente_estado,

                    $request->input('cpD'),
                    $destino_colonia,
                    $destino_estado,

                    $request->input('type'),
                    $peso_cotizar,
                    $request->input('largo'),
                    $request->input('ancho'),
                    $request->input('alto')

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

            $responseMan = $this->_cotizarManRender(
                $request->input('cpR'),
                $request->input('cpD'),
                $request->input('alto'),
                $request->input('largo'),
                $request->input('ancho'),
                $request->input('peso')
                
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
        $responseME2_P2G = null;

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

            $destino_flag = false;
            $destino_colonia = null;
            $destino_ciudad = null;
            $destino_estado = null;
            $destino_estado_code = null;

            
            $responseME2_P2G = $this->_zipcodesME('MX',$request->input('cpD'));
            if ($responseME2_P2G['status'] == 200) {
                $destino_flag = true;
                $destino_colonia = $responseME2_P2G['mi_envio']->neighborhood;
                $destino_ciudad = $responseME2_P2G['mi_envio']->municipality;
                $destino_estado = $responseME2_P2G['mi_envio']->state->name;
                $destino_estado_code = $responseME2_P2G['mi_envio']->state->code;
            }

            if($destino_flag){
            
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

                    $request->input('cpR'),
                    $request->input('cpD'),

                    $destino_colonia, 

                    $request->input('peso'),
                    $request->input('alto'),
                    $request->input('ancho'),
                    $request->input('largo'),
                    $request->input('type')
                    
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

        $paqueteria_servicios = \App\PaqueteriaServicio::all();

        //agregar la ganancia
        for ($i=0; $i < count($proveedores); $i++) { 

            $peso_cotizar = $this->_calculoPesoCotizar(
                $request->input('alto'),
                $request->input('ancho'),
                $request->input('largo'),
                $request->input('peso')
            );

            //$proveedores[$i]->comision = $this->_calculoComision($peso_cotizar,$proveedores[$i]->precio);

            
            
            if($request->input('type') == 'Sobre' || $request->input('type') == 'Caja'){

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

            }else if($request->input('type') == 'Tarima'){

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

            $proveedores[$i]->nombre_mostrar = null;
            $nombreMostrar = null;
            for ($j=0; $j < count($paqueteria_servicios); $j++) { 
                if(
                    (
                        $proveedores[$i]->api == $paqueteria_servicios[$j]->api &&
                        $proveedores[$i]->proveedor == $paqueteria_servicios[$j]->nombre_transportista &&
                        $proveedores[$i]->servicio_tipo_aux == $paqueteria_servicios[$j]->tipo_servicio
                    ) ||
                    (
                        $proveedores[$i]->api == $paqueteria_servicios[$j]->api &&
                        $proveedores[$i]->proveedor == "DHL" &&
                        $proveedores[$i]->servicio_tipo_aux == "especial" &&
                        $paqueteria_servicios[$j]->nombre_transportista == "DHL" &&
                        $paqueteria_servicios[$j]->tipo_servicio == "estandar"
                    )

                ){
                    $nombreMostrar = $paqueteria_servicios[$j]->nombre_mostrar ? : $paqueteria_servicios[$j]->nombre_transportista.' '.$paqueteria_servicios[$j]->tipo_servicio;
                }
            }
            $proveedores[$i]->nombre_mostrar = $nombreMostrar;
        }

        return response()->json([
            'servicios'=>$proveedores,
            'responseTK'=>$responseTK,
            'responseCM'=>$responseCM,
            'responseMan'=>$responseMan,
            'responseP2G'=>$responseP2G,
            'responseME2_P2G' => $responseME2_P2G,
        ], 200);

    }

    public function cotizarModoPrepagado(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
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

        $proveedores = [];

        $resultadosTK = [];
        $responseTK = null;
     
        //Teiker
        if($request->input('api') == '5'){

            $responseTK = $this->_cotizarTK(
                $request->input('cpR'),

                $request->input('cpD'),

                $request->input('tipo'),
                'descripcion',
                $request->input('largo'),
                $request->input('alto'),
                $request->input('ancho'),
                $request->input('peso_masa')
                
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
                        }/*else if(strstr($Cobertura, 'terrestre')){
                            $servicio_tipo_aux = 'estandar';
                            $flag_validado = true;
                        }else if(strstr($Cobertura, 'express')){
                            $servicio_tipo_aux = 'express';
                            $flag_validado = true;
                        }*/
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
                    }else if(strstr($imagen, 'pe.png')){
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
                            'api_5' => $proveedor,
                            'api_6' => null,
                            'api_7' => null,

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
        $responseCM = null;

        //CargoMart (solo trabaja con PaqueteExpress)
        if($request->input('api') == '7'){

            $remitente_flag = false;
            $remitente_colonia = null;
            $remitente_ciudad = null;
            $remitente_estado = null;
            $remitente_estado_code = null;

            $destino_flag = false;
            $destino_colonia = null;
            $destino_ciudad = null;
            $destino_estado = null;
            $destino_estado_code = null;

            $responseME1 = $this->_zipcodesME('MX',$request->input('cpR'));
            if ($responseME1['status'] == 200) {
                $remitente_flag = true;
                $remitente_colonia = $responseME1['mi_envio']->neighborhood;
                $remitente_ciudad = $responseME1['mi_envio']->municipality;
                $remitente_estado = $responseME1['mi_envio']->state->name;
                $remitente_estado_code = $responseME1['mi_envio']->state->code;

                $responseME2 = $this->_zipcodesME('MX',$request->input('cpD'));
                if ($responseME2['status'] == 200) {
                    $destino_flag = true;
                    $destino_colonia = $responseME2['mi_envio']->neighborhood;
                    $destino_ciudad = $responseME2['mi_envio']->municipality;
                    $destino_estado = $responseME2['mi_envio']->state->name;
                    $destino_estado_code = $responseME2['mi_envio']->state->code;
                }
            }

            if($remitente_flag && $destino_flag){

                $responseCM = $this->_cotizarCM(
    
                    $request->input('cpR'),
                    $remitente_colonia,
                    $remitente_estado,
    
                    $request->input('cpD'),
                    $destino_colonia,
                    $destino_estado,
    
                    $request->input('tipo'),
                    $request->input('peso'), //peso a cotizar
                    $request->input('largo'),
                    $request->input('ancho'),
                    $request->input('alto')
    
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
                }
                //pruebas
                //else{
                //    return $responseCM;
                //}
    
            }

            $proveedores = $resultadosCM;

        }

        $resultadosMan = [];
        $responseMan = null;

        //Manuable
        if($request->input('api') == '8'){
        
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
                $request->input('cpR'),
                $request->input('cpD'),
                $request->input('alto'),
                $request->input('largo'),
                $request->input('ancho'),
                $request->input('peso_masa')
                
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
                            'api_8' => $proveedor,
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
        $responseP2G = null;

        //Pak2Go
        if($request->input('api') == '4'){

            $destino_flag = false;
            $destino_colonia = null;
            $destino_ciudad = null;
            $destino_estado = null;
            $destino_estado_code = null;

            
            $responseME2_P2G = $this->_zipcodesME('MX',$request->input('cpD'));
            if ($responseME2_P2G['status'] == 200) {
                $destino_flag = true;
                $destino_colonia = $responseME2_P2G['mi_envio']->neighborhood;
                $destino_ciudad = $responseME2_P2G['mi_envio']->municipality;
                $destino_estado = $responseME2_P2G['mi_envio']->state->name;
                $destino_estado_code = $responseME2_P2G['mi_envio']->state->code;
            }

            if($destino_flag){
            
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

                    $request->input('cpR'),
                    $request->input('cpD'),

                    'colonia', 

                    $request->input('peso'),
                    $request->input('alto'),
                    $request->input('ancho'),
                    $request->input('largo'),
                    // $request->input('type')
                    $request->input('tipo')
                    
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
                                'api_4' => $proveedor,
                                'api_5' => null,
                                'api_6' => null,
                                'api_7' => null,
                            ];

                            array_push($resultadosP2G,$resul);

                        }
                        
                    }

                    
                }

                $proveedores = $resultadosP2G;

            }

        }


        for ($i=0; $i < count($proveedores); $i++) { 
            
            if ($proveedores[$i]->proveedor == 'Estafeta') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/ESTAFETA.png';
            }else if ($proveedores[$i]->proveedor == 'RedPack') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/REDPACK.png';
            }else if ($proveedores[$i]->proveedor == '99Minutos') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/99MINUTOS.png';
            }else if ($proveedores[$i]->proveedor == 'AmPm') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/AMPM.jpg';
            }else if ($proveedores[$i]->proveedor == 'PaqueteExpress') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/PAQUETE.png';
            }else if ($proveedores[$i]->proveedor == 'FedEx') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/FEDEX.png';
            }else if ($proveedores[$i]->proveedor == 'JTExpress') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/EXPRESS.png';
            }else if ($proveedores[$i]->proveedor == 'DHL') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/DHL.png';
            }else if ($proveedores[$i]->proveedor == 'TresGuerras') {
                $proveedores[$i]->imagen = 
                    'https://api.bennuu.mx/images/proveedores/TRESGUERRAS.png';
            }
        }

        $count_resultados = count($proveedores);

        return response()->json([
            'message'=>$count_resultados.' servicios disponibles.',
            'servicios'=>$proveedores,
            // 'responseTK'=>$responseTK,
            //'resultadosTK'=>$resultadosTK,
            // 'resultadosCM'=>$resultadosCM,
            // 'responseCM'=>$responseCM,
            // 'responseMan'=>$responseMan,
            'responseP2G'=>$responseP2G,
        ], 200);

    }




 
}
