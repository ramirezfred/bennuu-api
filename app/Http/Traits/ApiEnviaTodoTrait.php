<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;
use DateTime;

trait ApiEnviaTodoTrait
{
    //produccion
    // private static $base_url_ET = "https://apiqa.enviatodo.mx/index.php";
    // private static $path_ET = "/Api";
    // private static $token_ET = "eyJ0eXAiOiJqd3QiLCJhbGciOiJIUzI1NiJ9.eyJjb25zdW1lcktleSI6IlVzaWVsbGVvbmZhY3R1cmFzQGdtYWlsLmNvbSIsImNvbnN1bWVyU2VjcmV0IjoiJDJ5JDEwJDBWcVZEQU5LenZBeHpDT2JpLks0RnU1ZVg1ZjU1SGRsdUV4ZUlGQjdLM29DMlwva1JuMXpzMiIsImlzc3VlZEF0IjoiMjAyNC0wNi0xOVQxNTozMjowMS0wNjAwIiwidHRsIjo4NjQwMH0.FKkrBNuWnjug3rcBrfZxo1SjkHp4yJDv_8wxK9powXE";
    //pruebas
    private static $base_url_ET = "https://apiqa.enviatodo.mx/index.php";
    private static $path_ET = "/Api";
    private static $token_ET = "eyJ0eXAiOiJqd3QiLCJhbGciOiJIUzI1NiJ9.eyJjb25zdW1lcktleSI6IlVzaWVsbGVvbmZhY3R1cmFzQGdtYWlsLmNvbSIsImNvbnN1bWVyU2VjcmV0IjoiJDJ5JDEwJDBWcVZEQU5LenZBeHpDT2JpLks0RnU1ZVg1ZjU1SGRsdUV4ZUlGQjdLM29DMlwva1JuMXpzMiIsImlzc3VlZEF0IjoiMjAyNC0wNi0xOVQxNTozMjowMS0wNjAwIiwidHRsIjo4NjQwMH0.FKkrBNuWnjug3rcBrfZxo1SjkHp4yJDv_8wxK9powXE";

    public static function _getApiEnviaTodo()
    {
        //Produccion
        return [
            'base_url_TK'=>static::$base_url_ET,
            'path_TK'=>static::$path_ET,
        ];
        
    }

    public static function _getZipCodeET(
        $zip_code
    )
    {
       
        //Armando la peticion cURL
        // $fields = array();
    
        // $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ET.static::$path_ET."/get_zip_code/".$zip_code);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ET,
            "Content-Type: application/json",
            "x-api-key: enviatodo",
            "x-enviatodo-app: custom",
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Envia Todo',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'success') && $api_obj->success == true &&
                    property_exists($api_obj, 'message') && $api_obj->message == "success"
                ) {

                    return [
                        'status'=>200,
                        'envia_todo'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'success') && $api_obj->success == false &&
                    property_exists($api_obj, 'message')
                ){

                    return [
                        'status'=>409,
                        'error'=>$api_obj->message,
                        'envia_todo'=>$api_obj
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'envia_todo'=>$api_obj
                    ];
                }
                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envia_todo'=>$response
                ];
            }
                  
        }
    }

    public static function _cotizarET(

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
    )
    {
       
        //Armando la peticion cURL

        $tipo = "package";

        if($shipping_type == 'Caja'){
            $tipo = "package";
        }else if($shipping_type == 'Sobre'){
            $tipo = "package";
        }else if($shipping_type == 'Tarima'){
            $tipo = "2";
        }

        $fields = array(
            "type" => "order",
            //"provider_service_id" => $provider_service_id,
            "quotes" => array(
                "quantity" => 1,
                "user_id" => "40980",
                "shipping_type" => $tipo,
                "origin" => array(
                    "lat" => 0,
                    "lng" => 0,
                    "address_type_id" => 1,
                    "full_name" => $origin_full_name,
                    "email" => "hola@bennuu.mx",
                    "telephone" => $origin_telephone,
                    "street" => $origin_street,
                    "ext_number" => $origin_ext_number,
                    "int_number" => $origin_int_number,
                    "zip_code" => $origin_zip_code,
                    "suburb" => $origin_suburb,
                    "municipality" => $origin_municipality,
                    "town" => $origin_town,
                    "state" => $origin_state,
                    "state_code" => $origin_state_code,
                    "country_code" => "MX",
                    "reference" => $origin_reference,
                    //"client_account_id" => "1",
                    "default_addr" => "false"
                ),
                "destination" => array(
                    "lat" => 0,
                    "lng" => 0,
                    "address_type_id" =>2,
                    "full_name" => $destination_full_name,
                    "email" => "hola@bennuu.mx",
                    "telephone" => $destination_telephone,
                    "street" => $destination_street,
                    "ext_number" => $destination_ext_number,
                    "int_number" => $destination_int_number,
                    "zip_code" => $destination_zip_code,
                    "suburb" => $destination_suburb,
                    "municipality" => $destination_municipality,
                    "town" => $destination_town,
                    "state" => $destination_state,
                    "state_code" => $destination_state_code,
                    "country_code" => "MX",
                    "reference" => $destination_reference,
                    //"client_account_id" => "1",
                    "default_addr" => "false"
                ),
                "package" => array(
                    "name" => "package",
                    "product_type" => $package_product_type,
                    "unit_type" => $package_unit_type,
                    "package_content" => $package_content,
                    "amount_pkg" => $package_amount_pkg,
                    "height" => $package_height,
                    "width" => $package_width,
                    "length" => $package_length,
                    "weight" => $package_weight,
                    "real_weight" => $package_real_weight,
                    "volumetric_weight" => $package_volumetric_weight,
                    "bill_weight" => $package_bill_weight,
                    //"client_account_id" => 1,
                    "default_pkg" => false
                )
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ET.static::$path_ET."/rates_client");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ET,
            "Content-Type: application/json",
            "x-api-key: enviatodo",
            "x-enviatodo-app: custom",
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
                'error'=>'Error al conectar con Envia Todo',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'success') && $api_obj->success == true &&
                    property_exists($api_obj, 'message') && $api_obj->message == "success"
                ) {

                    return [
                        'status'=>200,
                        'envia_todo'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'success') && $api_obj->success == false &&
                    property_exists($api_obj, 'message')
                ){

                    return [
                        'status'=>409,
                        'error'=>$api_obj->message,
                        'envia_todo'=>$api_obj
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'envia_todo'=>$api_obj
                    ];
                }
                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envia_todo'=>$response
                ];
            }
                  
        }
    }

    public static function _ordenarET(
        $detail,
        $uuid
    )
    {
       
        //Armando la peticion cURL

        $fields = array(
            "order" => array(
                "type" => "create_order",
                "data" => array(
                    //"client_id" => "1",
                    "detail" => json_decode($detail),
                    "uuid" => $uuid
                )
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ET.static::$path_ET."/create_order");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ET,
            "Content-Type: application/json",
            "x-api-key: enviatodo",
            "x-enviatodo-app: custom",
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
                'error'=>'Error al conectar con Envia Todo',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'success') && $api_obj->success == true &&
                    property_exists($api_obj, 'message') && $api_obj->message == "success"
                ) {

                    return [
                        'status'=>200,
                        'envia_todo'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'success') && $api_obj->success == false &&
                    property_exists($api_obj, 'message')
                ){

                    return [
                        'status'=>409,
                        'error'=>$api_obj->message,
                        'envia_todo'=>$api_obj
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'envia_todo'=>$api_obj
                    ];
                }
                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envia_todo'=>$response
                ];
            }
                  
        }
    }

    public static function _cancelarET(
        $tracking_id
    )
    {
        $cancelled_at = date('Y-m-d\TH:i:s');
       
        //Armando la peticion cURL

        $fields = array(
            "client_id" => "39412",
            "tracking_ids" => array($tracking_id),
            "date" => array(
                "cancelled_at" => $cancelled_at
            ),
            "reason" => array(
                "value" => "7",
                "text" => "Esta guía se generó como prueba y no se pretende utilizar"
            ),
            "order_type" => "rates-batch-store-app",
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ET.static::$path_ET."/cancel_order");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ET,
            "Content-Type: application/json",
            "x-api-key: enviatodo",
            "x-enviatodo-app: custom",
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
                'error'=>'Error al conectar con Envia Todo',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'success') && $api_obj->success == true &&
                    property_exists($api_obj, 'message') && $api_obj->message == "success"
                ) {

                    return [
                        'status'=>200,
                        'envia_todo'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'success') && $api_obj->success == false &&
                    property_exists($api_obj, 'message')
                ){

                    return [
                        'status'=>409,
                        'error'=>$api_obj->message,
                        'envia_todo'=>$api_obj
                    ];
                }else{
                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'envia_todo'=>$api_obj
                    ];
                }
                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'envia_todo'=>$response
                ];
            }
                  
        }
    }


    

    

}
