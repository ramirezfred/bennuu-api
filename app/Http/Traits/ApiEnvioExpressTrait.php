<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiEnvioExpressTrait
{
    private static $API_Endpoint_EE = "https://rest.envioexpress.com/v1";
    private static $Usuario_EE = "tonii.jaam@gmail.com";
    private static $Clave_EE = "YdjmhmSF0C";


    public static function _getApiEnvioExpress()
    {
        //Produccion
        return [
            'API_Endpoint_EE'=>static::$API_Endpoint_EE,
            'Usuario_EE'=>static::$Usuario_EE,
            'Clave_EE'=>static::$Clave_EE,
        ];
        
    }

    public static function _cotizarEE(
        $alto, $ancho, $largo, $peso, $descripcion,
        $valor, $calleD, $numeroD,
        $coloniaD, $cpD, $calleR, $numeroR, $coloniaR,
        $cpR
    )
    {
       
        $fields = array(
            'alto' => $alto,
            'ancho' => $ancho,
            'largo' => $largo,
            'peso' => $peso,
            'descripcion' => $descripcion,
            'valor' => $valor,
            'seguro' => false,
            'recoleccion' => false,
            'calleD' => $calleD,
            'numeroD' => $numeroD,
            'coloniaD' => $coloniaD,
            'cpD' => $cpD,
            'calleR' => $calleR,
            'numeroR' => $numeroR,
            'coloniaR' => $coloniaR,
            'cpR' => $cpR,
        );

        /*$fields = array(
            'alto' => 25,
            'ancho' => 1,
            'largo' => 30,
            'peso' => 1,
            'descripcion' => "Sobre contactos",
            'valor' => 1500.00,
            'seguro' => false,
            'recoleccion' => false,
            'calleD' => "PINOS",
            'numeroD' => "05",
            'coloniaD' => "ARTESANOS",
            'cpD' => "44200",
            'calleR' => "EJIDO POPOCATL",
            'numeroR' => "25",
            'coloniaR' => "SANTIAGO SUR",
            'cpR' => "08800",
        );*/
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => static::$API_Endpoint_EE.'/CotizarNacional',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.static::$Usuario_EE,
            'Clave: '.static::$Clave_EE
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return [
                'status'=>409,
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ];
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return [
                    'status'=>409,
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ];
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return [
                    'status'=>409,
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ];
            }
            else{
                return [
                    'status'=>200,
                    'envioexpress'=>$envioexpress_obj
                ];
            }

        }
    }

    public function _guiaEE(
        $codigoServicio,
        $nombreR,
        $apellidoR,
        $telefonoR,
        $empresaR,
        $nombreD,
        $apellidoD,
        $telefonoD,
        $empresaD
    )
    {


        $fields = array(
            "codigoServicio"=> $codigoServicio,
            "nombreR"=> $nombreR,
            "apellidoR"=> $apellidoR,
            "telefonoR"=> $telefonoR,
            "empresaR"=> $empresaR,
            "nombreD"=> $nombreD,
            "apellidoD"=> $apellidoD,
            "telefonoD"=> $telefonoD,
            "empresaD"=> $empresaD,
            "recoleccion"=> false,
            "fechaRecoleccion"=> "",
        );
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          //CURLOPT_URL => static::$API_Endpoint_EE.'/GuiaNacional_sandbox',
          CURLOPT_URL => static::$API_Endpoint_EE.'/GuiaNacional',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.static::$Usuario_EE,
            'Clave: '.static::$Clave_EE
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return [
                'status'=>409,
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ];
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return [
                    'status'=>409,
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ];
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return [
                    'status'=>409,
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ];
            }
            else{
                return [
                    'status'=>200,
                    'envioexpress'=>$envioexpress_obj
                ];
            }

        }
    }

    public function _cancelacionGuia($guia)
    {

        $fields = array(
            //"Guia"=> $request->input('Guia'),
            "guia"=> $guia,
        );
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => static::$API_Endpoint_EE.'/Cancelar',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.static::$Usuario_EE,
            'Clave: '.static::$Clave_EE
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return [
                'status'=>409,
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ];
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {

                if ($envioexpress_obj->Mensaje == 'En Proceso de Cancelacion' ||
                    $envioexpress_obj->Mensaje == 'Cancelada') {
                    return [
                        'status'=>200,
                        'envioexpress'=>[
                            'Resultado'=>(object)[
                                'Estado' => 'En proceso de cancelación',
                                'Consulta' => true,
                            ]
                        ],
                        'API'=>'Internow'
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>$envioexpress_obj->Mensaje,
                        'envioexpress'=>$envioexpress_obj
                    ];    
                }
                
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {

                if ($envioexpress_obj->mensaje == 'En Proceso de Cancelacion' || 
                    $envioexpress_obj->mensaje == 'Cancelada') {
                    return [
                        'status'=>200,
                        'envioexpress'=>(object)[
                            'Resultado'=>[
                                'Estado' => 'En proceso de cancelación',
                                'Consulta' => true,
                            ]
                        ],
                        'API'=>'Internow'
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>$envioexpress_obj->mensaje,
                        'envioexpress'=>$envioexpress_obj
                    ];    
                }

            }
            else{
                return [
                    'status'=>200,
                    'envioexpress'=>$envioexpress_obj,
                    'API'=>'envioexpress'
                ];
            }

        }
    }

    

}
