<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;

use Exception;


trait ApiManuableTrait
{
    //produccion
    private static $base_url_Man = "http://ec2-34-209-178-62.us-west-2.compute.amazonaws.com";
    private static $path_Man = ":4000/api";
    private static $user_Man = "Usielleonfacturas@gmail.com";
    private static $password_Man = "9JqsAy%85'2^*8a_5";
    private static $token_Man = "eyJhbGciOiJIUzUxMiIsInR5cCI6IkpXVCJ9.eyJhdWQiOiJtYW51YWJsZV9hcGkiLCJleHAiOjE3MzY0NTQzODksImlhdCI6MTczNjM2Nzk4OSwiaXNzIjoibWFudWFibGVfYXBpIiwianRpIjoiNmZjNTI3MjMtNWNhYS00Zjc2LWFjNzgtMWEwNGZkMTE2YjBmIiwibmJmIjoxNzM2MzY3OTg4LCJzdWIiOiIyOSIsInR5cCI6ImFjY2VzcyJ9.ewaDigz0YvOjdfTMHZWwrPRu50LndhQnpHs83Y6BSj7u6mgJS1VDG1FlWubmzbOpg_0Qjcj4Ec2Wp8Y2Vj3_GQ";

    //pruebas
    // private static $base_url_Man = "http://ec2-54-188-18-143.us-west-2.compute.amazonaws.com";
    // private static $path_Man = ":4000/api";
    // private static $user_Man = "Usielleonfacturas@gmail.com";
    // private static $password_Man = "6sa452_{14N6";
    // private static $token_Man = "eyJhbGciOiJIUzUxMiIsInR5cCI6IkpXVCJ9.eyJhdWQiOiJtYW51YWJsZV9hcGkiLCJleHAiOjE3MzY0NTQzODksImlhdCI6MTczNjM2Nzk4OSwiaXNzIjoibWFudWFibGVfYXBpIiwianRpIjoiNmZjNTI3MjMtNWNhYS00Zjc2LWFjNzgtMWEwNGZkMTE2YjBmIiwibmJmIjoxNzM2MzY3OTg4LCJzdWIiOiIyOSIsInR5cCI6ImFjY2VzcyJ9.ewaDigz0YvOjdfTMHZWwrPRu50LndhQnpHs83Y6BSj7u6mgJS1VDG1FlWubmzbOpg_0Qjcj4Ec2Wp8Y2Vj3_GQ";
    
    public static function _quitarAcentosMan($cadena) {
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

    public static function _loginMan2()
    {
       
        //Armando la peticion cURL

        $fields = array(
            "email" => static::$user_Man,
            "password" => static::$password_Man,
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_Man.static::$path_Man."/session");
        // curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        //     "Content-Type: application/json"
        // ));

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
                'error'=>'Error al conectar con Manuable',
                'manuable'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (property_exists($api_obj, 'token')) {

                    return [
                        'status'=>200,
                        'manuable'=>$api_obj
                    ];
                    

                }else if (property_exists($api_obj, 'errors')) {

                    return [
                        'status'=>409,
                        'error'=>$api_obj->errors->details,
                        'manuable'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'manuable'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'manuable'=>$response
                ];
            }
                  
          
        }
    }

    public static function _cotizarMan(
        $O_zip_code, $D_zip_code,
        $height, $length, $width,
        $weight
    )
    {

        $responseLoginMan = self::_loginMan();

        if ($responseLoginMan['status'] == 200) {

            $token = $responseLoginMan['manuable']->token; 

        }
        else{
            return response()->json([
                'error'=>$responseLoginMan['error'],
                'responseMan'=>$responseLoginMan
            ], 500);
        }
       
        //Armando la peticion cURL
        $fields = array(
            "address_from" => array(
                "country_code" => "MX",
                "zip_code" => $O_zip_code
            ),
            "address_to" => array(
                "country_code" => "MX",
                "zip_code" => $D_zip_code
            ),
            "parcel" => array(
                "currency" => "MXN",
                "distance_unit" => "CM",
                "height" => $height,
                "length" => $length,
                "mass_unit" => "KG",
                "weight" => $weight,
                "width" => $width,
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_Man.static::$path_Man."/rates");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$token,
            "Content-Type: application/json",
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
                'error'=>'Error al conectar con Manuable',
                'manuable'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (property_exists($api_obj, 'data')) {

                    return [
                        'status'=>200,
                        'manuable'=>$api_obj
                    ];
                    

                }else if (property_exists($api_obj, 'errors')) {

                    $output = "";

                    foreach ($api_obj->errors as $key => $messages) {
                        if (is_array($messages) && count($messages) > 0) {
                            // Tomar el primer mensaje de error
                            $output = "$key " . $messages[0];
                            break; // Salir después de encontrar el primer error (opcional)
                        }
                    }

                    return [
                        'status'=>409,
                        'error'=>$output,
                        'manuable'=>$api_obj
                    ];

                }else if (property_exists($api_obj, 'error')) {

                    return [
                        'status'=>409,
                        'error'=>$api_obj->error,
                        'manuable'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'manuable'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'manuable'=>$response
                ];
            }
                  
          
        }
    }

    public static function _ordenarMan(
        
        $name_from,
        $street1_from,
        $neighborhood_from,
        $external_number_from,
        $city_from,
        $state_from,
        $phone_from,
        $reference_from,

        $name_to,
        $street1_to,
        $neighborhood_to,
        $external_number_to,
        $city_to,
        $state_to,
        $phone_to,
        $reference_to,

        $product_value,
        $content,
        $rate_token

    )
    {
        $responseLoginMan = self::_loginMan();

        if ($responseLoginMan['status'] == 200) {

            $token = $responseLoginMan['manuable']->token; 

        }
        else{
            return response()->json([
                'error'=>$responseLoginMan['error'],
                'responseMan'=>$responseLoginMan
            ], 500);
        }

        // Extraer los últimos 18 caracteres
        $reference_from = substr($reference_from, -18);
        $reference_to = substr($reference_to, -18);
       
        //Armando la peticion cURL
        
        $fields = array(
            "address_from" => array(
                "name" => self::_quitarAcentosMan($name_from),
                "street1" => self::_quitarAcentosMan($street1_from),
                "neighborhood" => self::_quitarAcentosMan($neighborhood_from),
                "external_number" => $external_number_from,
                "city" => self::_quitarAcentosMan($city_from),
                "state" => self::_quitarAcentosMan($state_from),
                "phone" => $phone_from,
                "email" => "hola@bennuu.mx",
                "country" => "MEXICO",
                "country_code" => "MX",
                "reference" => self::_quitarAcentosMan($reference_from),
            ),
            "address_to" => array(
                "name" => self::_quitarAcentosMan($name_to),
                "street1" => self::_quitarAcentosMan($street1_to),
                "neighborhood" => self::_quitarAcentosMan($neighborhood_to),
                "external_number" => $external_number_to,
                "city" => self::_quitarAcentosMan($city_to),
                "state" => self::_quitarAcentosMan($state_to),
                "phone" => $phone_to,
                "email" => "hola@bennuu.mx",
                "country" => "MEXICO",
                "country_code" => "MX",
                "reference" => self::_quitarAcentosMan($reference_to),
            ),
            "parcel" => array(
                "currency" => "MXN",
                "product_id" => "0",
                "product_value" => $product_value,
                "quantity_products" => 1,
                "content" => self::_quitarAcentosMan($content) //(antes reason_code)
                // "content" => "GIFT"

            ),
            "label_format" => "PDF", //Formato de impresión (PDF/THERMAL) por defecto PDF
            "rate_token" => $rate_token //UUID de la cotización a elegir
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_Man.static::$path_Man."/labels");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$token,
            "Content-Type: application/json",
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
                'error'=>'Error al conectar con Manuable',
                'manuable'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (property_exists($api_obj, 'data')) {

                    return [
                        'status'=>200,
                        'manuable'=>$api_obj
                    ];
                    

                }else if (property_exists($api_obj, 'errors')) {

                    $output = "";

                    foreach ($api_obj->errors as $key => $messages) {
                        if (is_array($messages) && count($messages) > 0) {
                            // Tomar el primer mensaje de error
                            $output = "$key " . $messages[0];
                            break; // Salir después de encontrar el primer error (opcional)
                        }
                    }

                    return [
                        'status'=>409,
                        'error'=>$output,
                        'manuable'=>$api_obj
                    ];

                }else if (property_exists($api_obj, 'error')) {

                    return [
                        'status'=>409,
                        'error'=>$api_obj->error,
                        'manuable'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'manuable'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'manuable'=>$response
                ];
            }
                  
          
        }
    }

    public static function _loginMan() {
        try {
            // Configuración básica de la petición
            $fields = [
                "email" => static::$user_Man,
                "password" => static::$password_Man,
            ];
            
            // Convertir a JSON con manejo de errores
            $jsonFields = json_encode($fields);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Error al codificar JSON: ' . json_last_error_msg());
            }
    
            // Inicializar cURL con validación
            $ch = curl_init();
            if ($ch === false) {
                throw new Exception('No se pudo inicializar cURL');
            }
    
            // URL completa para logging
            $url = static::$base_url_Man . static::$path_Man . "/session";
            
            // Configuración mejorada de cURL
            $curlOptions = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonFields,
                CURLOPT_SSL_VERIFYPEER => false, // Considera cambiar a true en producción
                CURLOPT_CONNECTTIMEOUT => 10, // Timeout de conexión
                CURLOPT_TIMEOUT => 30, // Timeout de la operación
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($jsonFields)
                ],
                CURLOPT_VERBOSE => true // Ayuda en debugging
            ];
    
            // Aplicar opciones con validación
            foreach ($curlOptions as $option => $value) {
                if (curl_setopt($ch, $option, $value) === false) {
                    throw new Exception('Error al configurar opción cURL: ' . $option);
                }
            }
    
            // Ejecutar la petición
            $response = curl_exec($ch);
            
            // Obtener información adicional para debugging
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errorNo = curl_errno($ch);
            $errorMsg = curl_error($ch);
            
            // Logging para debugging
            error_log("API Request to: " . $url);
            error_log("HTTP Code: " . $httpCode);
            error_log("cURL Error Number: " . $errorNo);
            error_log("cURL Error Message: " . $errorMsg);
    
            if ($response === false) {
                throw new Exception('Error en la petición cURL: ' . $errorMsg);
            }
    
            curl_close($ch);
    
            // Procesar respuesta
            $api_obj = json_decode($response);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Error al decodificar respuesta JSON: ' . json_last_error_msg());
            }
    
            if (!$api_obj) {
                throw new Exception('Respuesta vacía del servidor');
            }
    
            // Validar respuesta
            if (property_exists($api_obj, 'token')) {
                return [
                    'status' => 200,
                    'manuable' => $api_obj
                ];
            } elseif (property_exists($api_obj, 'errors')) {
                return [
                    'status' => 409,
                    'error' => $api_obj->errors->details,
                    'manuable' => $api_obj
                ];
            }
    
            throw new Exception('Formato de respuesta inesperado');
    
        } catch (Exception $e) {
            error_log("Error en loginMan: " . $e->getMessage());
            return [
                'status' => 409,
                'error' => $e->getMessage(),
                'manuable' => null
            ];
        }
    }

    public static function _cotizarManRender(
        $O_zip_code, $D_zip_code,
        $height, $length, $width,
        $weight
    )
    {


        //Armando la peticion cURL
        $fields = array(
            "O_zip_code" => $O_zip_code,
            "D_zip_code" => $D_zip_code,
            "height" => $height,
            "length" => $length,
            "weight" => $weight,
            "width" => $width,
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        //curl_setopt($ch, CURLOPT_URL, "https://api-manuable-node.onrender.com/cotizar");
        curl_setopt($ch, CURLOPT_URL, "http://ec2-18-117-92-145.us-east-2.compute.amazonaws.com/cotizar");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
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
                'error'=>'Error al conectar con Render',
                'manuable'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                
                if($api_obj->status == "success"){
                    return [
                        'status'=>200,
                        'manuable'=>$api_obj->manuable
                    ];
                }else{

                    if (property_exists($api_obj->manuable, 'errors')) {

                        $output = "";
    
                        foreach ($api_obj->manuable->errors as $key => $messages) {
                            if (is_array($messages) && count($messages) > 0) {
                                // Tomar el primer mensaje de error
                                $output = "$key " . $messages[0];
                                break; // Salir después de encontrar el primer error (opcional)
                            }
                        }
    
                        return [
                            'status'=>409,
                            'error'=>$output,
                            'manuable'=>$api_obj->manuable
                        ];
    
                    }else if (property_exists($api_obj->manuable, 'error')) {
    
                        return [
                            'status'=>409,
                            'error'=>$api_obj->manuable->error,
                            'manuable'=>$api_obj->manuable
                        ];
    
                    }else{
    
                        return [
                            'status'=>409,
                            'error'=>'Error en formato de la respuesta',
                            'manuable'=>$api_obj->manuable
                        ];
                    }

                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'manuable'=>$response
                ];
            }
                  
          
        }
    }

    public static function _ordenarManRender(
        $name_from,
        $street1_from,
        $neighborhood_from,
        $external_number_from,
        $city_from,
        $state_from,
        $phone_from,
        $reference_from,

        $name_to,
        $street1_to,
        $neighborhood_to,
        $external_number_to,
        $city_to,
        $state_to,
        $phone_to,
        $reference_to,

        $product_value,
        $content,
        $rate_token
    )
    {

        // Extraer los últimos 18 caracteres
        $reference_from = substr($reference_from, -18);
        $reference_to = substr($reference_to, -18);


        //Armando la peticion cURL
        $fields = array(
            "name_from" => self::_quitarAcentosMan($name_from),
            "street1_from" => self::_quitarAcentosMan($street1_from),
            "neighborhood_from" => self::_quitarAcentosMan($neighborhood_from),
            "external_number_from" => $external_number_from,
            "city_from" => self::_quitarAcentosMan($city_from),
            "state_from" => self::_quitarAcentosMan($state_from),
            "phone_from" => $phone_from,
            "reference_from" => self::_quitarAcentosMan($reference_from),

            "name_to" => self::_quitarAcentosMan($name_to),
            "street1_to" => self::_quitarAcentosMan($street1_to),
            "neighborhood_to" => self::_quitarAcentosMan($neighborhood_to),
            "external_number_to" => $external_number_to,
            "city_to" => self::_quitarAcentosMan($city_to),
            "state_to" => self::_quitarAcentosMan($state_to),
            "phone_to" => $phone_to,
            "reference_to" => self::_quitarAcentosMan($reference_to),

            "product_value" => $product_value,
            "content" => self::_quitarAcentosMan($content),
            "rate_token" => $rate_token
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        //curl_setopt($ch, CURLOPT_URL, "https://api-manuable-node.onrender.com/ordenar");
        curl_setopt($ch, CURLOPT_URL, "http://ec2-18-117-92-145.us-east-2.compute.amazonaws.com/ordenar");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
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
                'error'=>'Error al conectar con Render',
                'manuable'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                
                if($api_obj->status == "success"){
                    return [
                        'status'=>200,
                        'manuable'=>$api_obj->manuable
                    ];
                }else{

                    if (property_exists($api_obj->manuable, 'errors')) {

                        $output = "";
    
                        foreach ($api_obj->manuable->errors as $key => $messages) {
                            if (is_array($messages) && count($messages) > 0) {
                                // Tomar el primer mensaje de error
                                $output = "$key " . $messages[0];
                                break; // Salir después de encontrar el primer error (opcional)
                            }
                        }
    
                        return [
                            'status'=>409,
                            'error'=>$output,
                            'manuable'=>$api_obj->manuable
                        ];
    
                    }else if (property_exists($api_obj->manuable, 'error')) {
    
                        return [
                            'status'=>409,
                            'error'=>$api_obj->manuable->error,
                            'manuable'=>$api_obj->manuable
                        ];
    
                    }else{
    
                        return [
                            'status'=>409,
                            'error'=>'Error en formato de la respuesta',
                            'manuable'=>$api_obj->manuable
                        ];
                    }

                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'manuable'=>$response
                ];
            }
                  
          
        }
    }

    

   
    

}
