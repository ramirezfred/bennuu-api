<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiEnviosPerrosTrait
{
    //produccion
    // private static $base_url_EP = "https://app.enviosperros.com";
    // private static $path_EP = "/api/v1";
    // private static $token_EP = "TZjxibON471qfGD7Zp7zCa5K4XnXr0nyl17HRU1Y";
    //pruebas
    private static $base_url_EP = "https://staging-app.enviosperros.com";
    private static $path_EP = "/api/v1";
    private static $token_EP = "thoSm3G9ub2jmAUmXkiXXRMiSPU6ajsmkHcJ5pJn";


    public static function _getApiEnviosPerros()
    {
        //Produccion
        return [
            'base_url_EP'=>static::$base_url_EP,
            'path_EP'=>static::$path_EP,
            'token_EP'=>static::$token_EP,
        ];
        
    }

    public static function _cotizarEP(
        $depth, $width, $height, $weight, $origin_codePostal,
        $destination_codePostal
    )
    {
       
        //Armando la peticion cURL
        /*$fields = array(
            "depth" => "11",
            "width" => "11",
            "height" => "11",
            "weight" => "20",
            "origin" => array(
                "codePostal" => "72260",
            ), 
            "destination" => array(
                "codePostal" => "64210",
            ),    
        );*/

        $fields = array(
            "api_token" => static::$token_EP,
            "depth" => $depth,
            "width" => $width,
            "height" => $height,
            "weight" => $weight,
            "origin" => array(
                "codePostal" => $origin_codePostal,
            ), 
            "destination" => array(
                "codePostal" => $destination_codePostal,
            ),    
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_EP.static::$path_EP."/shipping/rates");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_EP,
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return [
                        'status'=>200,
                        'envios_perros'=>$envios_perros_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ];
            }
                  
          
        }
    }

    public function _ordersEP(

        $deliveryType,

        $type,
        $depth,
        $width,
        $height,
        $weight,
        $description,
        $claveProdServ,
        $descripcion_producto,
        $clave_unidad,
        $nombre_unidad,
        $valor_mercancia, 

        $company_origin,
        $street_origin,
        $interior_number_origin,
        $outdoor_number_origin,
        $zip_code_origin,
        $neighborhood_origin,
        $city_origin,
        $state_origin,
        $references_origin,
        $name_origin,
        $email_origin,
        $phone_origin,
        $rfc_origin,

        $company_dest,
        $street_dest,
        $interior_number_dest,
        $outdoor_number_dest,
        $zip_code_dest,
        $neighborhood_dest,
        $city_dest,
        $state_dest,
        $references_dest,
        $name_dest,
        $email_dest,
        $phone_dest,
        $rfc_dest

    )
    {
             
        $valor_mercancia = floatval($valor_mercancia);

        $fields = array(  
           "deliveryType"=>$deliveryType,
            //"deliveryType"=>"ESTAFETA_ECONOMICO",
           "packageSize"=>
                array(
                    "type"=>$type,
                    "depth" => $depth,
                    "width" => $width,
                    "height" => $height,
                    "weight" => $weight,
                    "description"=>$description,
                    "claveProdServ"=>$claveProdServ,
                    "descripcion_producto" => $descripcion_producto,
                    "clave_unidad" => $clave_unidad,
                    "nombre_unidad" => $nombre_unidad,
                    "valor_mercancia" => $valor_mercancia 

                ), 
           "origin"=>
               array(
                   "company_origin"=>$company_origin,
                   "street_origin"=>$street_origin,
                   "interior_number_origin"=>$interior_number_origin,
                   "outdoor_number_origin"=>$outdoor_number_origin,
                   "zip_code_origin"=>$zip_code_origin,
                   "neighborhood_origin"=>$neighborhood_origin,
                   "city_origin"=>$city_origin,
                   "state_origin"=>$state_origin,
                   "references_origin"=>$references_origin,
                   "name_origin"=>$name_origin,
                   "email_origin"=>$email_origin,
                   "phone_origin"=>$phone_origin,
                   "save_origin"=>false,
                   "rfc_origin"=>$rfc_origin
                    
               ),
            "destination"=> 
                array(
                   "company_dest"=>$company_dest,
                   "street_dest"=>$street_dest,
                   "interior_number_dest"=>$interior_number_dest,
                   "outdoor_number_dest"=>$outdoor_number_dest,
                   "zip_code_dest"=>$zip_code_dest,
                   "neighborhood_dest"=>$neighborhood_dest,
                   "city_dest"=>$city_dest,
                   "state_dest"=>$state_dest,
                   "references_dest"=>$references_dest,
                   "name_dest"=>$name_dest,
                   "email_dest"=>$email_dest,
                   "phone_dest"=>$phone_dest,
                   "save_dest"=>false,
                   "ocurre"=>false,
                   "rfc_dest"=>$rfc_dest,
                   "notify_email_dest"=>false
               )
        );

        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        // return response()->json(['fields1'=>$fields1,
        //     'fields'=>$fields], 200);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_EP.static::$path_EP."/orders");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_EP,
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {

            /*$newError=\App\Error::create([
                'msg'=>'Error al conectar con Envios Perros',
                'deliveryType'=>$request->input('deliveryType'),
                'valor_mercancia'=>$valor_mercancia,
                'data'=>$err,
            ]);*/

            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return [
                        'status'=>200,
                        'envios_perros'=>$envios_perros_obj
                    ];

                }else{

                    /*$newError=\App\Error::create([
                        'msg'=>'Error en el response',
                        'deliveryType'=>$request->input('deliveryType'),
                        'valor_mercancia'=>$valor_mercancia,
                        'data'=>$response,
                    ]);*/

                    return [
                        'status'=>409,
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ];
                }

                
            }else{

                /*$newError=\App\Error::create([
                    'msg'=>'Sin respuesta',
                    'deliveryType'=>$request->input('deliveryType'),
                    'valor_mercancia'=>$valor_mercancia,
                    'data'=>$response,
                ]);*/

                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ];
            }
          
        }  

    }

    public function _guideOrderEP($reference)
    {
        //$reference = $request->input('reference');

        $fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_EP.static::$path_EP."/guide/order?reference=".$reference);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_EP,
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        //curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        //curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (is_array($envios_perros_obj)) {

                    return [
                        'status'=>200,
                        'envios_perros'=>$envios_perros_obj
                    ];

                }else{
                    if (property_exists($envios_perros_obj, 'error')) {
                        return [
                            'status'=>409,
                            'error'=>$envios_perros_obj->error,
                            'envios_perros'=>$envios_perros_obj
                        ];  
                    }else{
                        return [
                            'status'=>409,
                            'error'=>'Error',
                            'envios_perros'=>$envios_perros_obj
                        ];    
                    }
                    
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ];
            }
                  
          
        }  

    }

    public function _cancelOrderEP($reference)
    {
        //$reference = $request->input('reference');

        // $data = '{ "referens":["'.$reference.'"] }';
        // return $data;

        $fields = array(  
           "referens"=>array($reference),
        );
             
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_EP.static::$path_EP."/cancel/order");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_EP,
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, '{ "referens":['.$reference.'] }');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return [
                        'status'=>200,
                        'envios_perros'=>$envios_perros_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ];
            }
                  
          
        }  

    }

    

}
