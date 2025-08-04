<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiPak2GoTrait
{
    //produccion
    private static $base_url_P2G = "https://epak.pak2go.com";
    private static $path_P2G = "/v1";
    private static $user_P2G = "";
    private static $password_P2G = "";
    private static $token_P2G = "FGcXe0zM0YhWndGMdn1ABWcOetMsAOLCscQucSamuewt";

    //pruebas

    // https://pak-sandbox.pak2go.digital/api_docs#Pak2go-api
    // https://pak-sandbox.pak2go.digital/users/sign_in

    // private static $base_url_P2G = "https://pak-sandbox.pak2go.digital";
    // private static $path_P2G = "/v1";
    // private static $user_P2G = "usielconese@gmail.com";
    // private static $password_P2G = "@Prueba12345";
    // private static $token_P2G = "PT1rssxJ2wqxVbSky7PB7rgppaJ0AWcaipsjHUJQKGst";


    public static function _quitarAcentosP2G($cadena) {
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

    public static function _cotizarP2G(
        $zip_from, $zip_to, 
        $to_neighbornhood,
        $weight, $height, $width, $length,
        $type_of
    )
    {
       
        //Armando la peticion cURL

        $tipo = "box";
        if($type_of == 'Caja'){
            $tipo = "box";
        }else if($type_of == 'Sobre'){
            $tipo = "envelope";
            $weight = 0.5; // Peso máximo para sobres
        }else if($type_of == 'Tarima'){
            $tipo = "tarima";
        }

        $fields =  array(
            "zip_from" => $zip_from,
            "zip_to" => $zip_to,
            "to_neighbornhood" => self::_quitarAcentosP2G($to_neighbornhood),
            "parcel" => array(
                "weight" => $weight,
                "height" => $height,
                "width" => $width,
                "length" => $length,
                "type_of" => $tipo
            )
        );
    
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_P2G . static::$path_P2G . "/quotations");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Token token=" . static::$token_P2G,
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

            return [
                'status'=>409,
                'error'=>'Error al conectar con Pak2Go',
                'pak2go'=>$err
            ];
        } else {
        
            $api_obj = json_decode($response);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'status' => 409,
                    'error' => 'Error al decodificar JSON: ' . json_last_error_msg(),
                    'pak2go' => $response
                ];
            }

            if (is_array($api_obj)) {
                return [
                    'status' => 200,
                    'pak2go' => $api_obj
                ];
            }

            // Caso de error con campo `errors` simple o anidado
            if (is_object($api_obj) && property_exists($api_obj, 'errors')) {
                $errores = [];

                if (is_array($api_obj->errors)) {
                    // Ej: { "errors": { "zip": ["mensaje"] } }
                    $errores = $api_obj->errors;
                } else if (is_object($api_obj->errors)) {
                    // Convertimos objetos anidados a array de errores legibles
                    foreach ($api_obj->errors as $campo => $mensaje) {
                        if (is_array($mensaje)) {
                            $errores[] = $campo . ': ' . implode(', ', $mensaje);
                        } elseif (is_object($mensaje)) {
                            foreach ($mensaje as $subcampo => $detalle) {
                                $errores[] = "$campo.$subcampo: " . implode(', ', $detalle);
                            }
                        } else {
                            $errores[] = $campo . ': ' . $mensaje;
                        }
                    }
                } else {
                    // Texto plano
                    $errores[] = $api_obj->errors;
                }

                return [
                    'status' => 409,
                    'error' => $errores,
                    'pak2go' => $api_obj
                ];
            }

            // Caso error
            if (is_object($api_obj) && (property_exists($api_obj, 'error') || property_exists($api_obj, 'message') || property_exists($api_obj, 'code'))) {
                if(property_exists($api_obj, 'error')){
                    return [
                        'status' => 409,
                        'error' => $api_obj->error,
                        'pak2go' => $api_obj
                    ];
                }else if(property_exists($api_obj, 'message')){
                    return [
                        'status' => 409,
                        'error' => $api_obj->message,
                        'pak2go' => $api_obj
                    ];
                }else if(property_exists($api_obj, 'code')){
                    return [
                        'status' => 409,
                        'error' => $api_obj->message,
                        'pak2go' => $code
                    ];
                }
            }

            // Si no cumple ninguna estructura conocida
            return [
                'status' => 409,
                'error' => 'Formato de respuesta inesperado',
                'pak2go' => $api_obj
            ];     
          
        }
    }

    public static function _envioP2G(
        // Dirección de origen
        $from_province, $from_city, $from_name, $from_zip,
        $from_address1, $from_company, $from_address2, 
        $from_phone, $from_rfc,

        // Paquete
        $weight,
        $height, $width, $length,
        $contents, $product_code_sat, $type_of,

        // Dirección de destino
        $to_province, $to_city, $to_name, $to_zip,
        $to_address1, $to_company, $to_address2, 
        $to_phone, $to_rfc,
        $to_reference
    ) {

        $weight = intval($weight);
        $height = intval($height);
        $width = intval($width);
        $length = intval($length);
        
        $tipo = "box";
        if($type_of == 'Caja'){
            $tipo = "box";
        }else if($type_of == 'Sobre'){
            $tipo = "envelope";
            $weight = 0.5; // Peso máximo para sobres
        }else if($type_of == 'Tarima'){
            $tipo = "tarima";
        }

        $reference_number = 'ENV-' . round(microtime(true) * 1000);
        // $reference_number = 'ENV-' . rand(100000, 999999); // Ejemplo: ENV-834728

        $fields = [
            "address_from" => [
                "province" => self::_quitarAcentosP2G($from_province),
                "city" => self::_quitarAcentosP2G($from_city),
                "name" => self::_quitarAcentosP2G($from_name),
                "zip" => $from_zip,
                "country" => "MX",
                "address1" => self::_quitarAcentosP2G($from_address1),
                "company" => self::_quitarAcentosP2G($from_company),
                "address2" => self::_quitarAcentosP2G($from_address2),
                "phone" => self::_quitarAcentosP2G($from_phone),
                "email" => "hola@bennuu.mx",
                "rfc" => $from_rfc
            ],
            "parcels" => [[
                "weight" => $weight,
                "distance_unit" => "CM",
                "mass_unit" => "KG",
                "height" => $height,
                "width" => $width,
                "length" => $length,
                "contents" => self::_quitarAcentosP2G($contents),
                "product_code_sat" => $product_code_sat,
                "type_of" => $tipo
            ]],
            "address_to" => [
                "deliver_type" => "address", //indica si el tipo de entrega es a domicilio o a ocurre.
                "province" => self::_quitarAcentosP2G($to_province),
                "city" => self::_quitarAcentosP2G($to_city),
                "name" => self::_quitarAcentosP2G($to_name),
                "zip" => $to_zip,
                "country" => "MX",
                "address1" => self::_quitarAcentosP2G($to_address1),
                "company" => self::_quitarAcentosP2G($to_company),
                "address2" => self::_quitarAcentosP2G($to_address2),
                "phone" => $to_phone,
                "email" => "hola@bennuu.mx",
                "rfc" => $to_rfc,
                "reference" => self::_quitarAcentosP2G($to_reference)
            ],
            "reference_number" => $reference_number,
        ];

        $fields_json = json_encode($fields);

        file_put_contents('log_guias.txt', print_r($fields_json, true), FILE_APPEND);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_P2G . static::$path_P2G . "/shipments");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token token=" . static::$token_P2G,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_json);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return [
                'status' => 409,
                'error' => 'Error al conectar con Pak2Go',
                'pak2go' => $err
            ];
        }

        $api_obj = json_decode($response);

        file_put_contents('log_guias.txt', print_r($api_obj, true), FILE_APPEND);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 409,
                'error' => 'Error al decodificar JSON: ' . json_last_error_msg(),
                'pak2go' => $response
            ];
        }

        // Caso exitoso: contiene `data`
        if (is_object($api_obj) && property_exists($api_obj, 'data')) {
            return [
                'status' => 200,
                'pak2go' => $api_obj
            ];
        }

        // Caso de error con campo `errors` simple o anidado
        if (is_object($api_obj) && property_exists($api_obj, 'errors')) {
            $errores = [];

            if (is_array($api_obj->errors)) {
                // Ej: { "errors": { "zip": ["mensaje"] } }
                $errores = $api_obj->errors;
            } else if (is_object($api_obj->errors)) {
                // Convertimos objetos anidados a array de errores legibles
                foreach ($api_obj->errors as $campo => $mensaje) {
                    if (is_array($mensaje)) {
                        $errores[] = $campo . ': ' . implode(', ', $mensaje);
                    } elseif (is_object($mensaje)) {
                        foreach ($mensaje as $subcampo => $detalle) {
                            $errores[] = "$campo.$subcampo: " . implode(', ', $detalle);
                        }
                    } else {
                        $errores[] = $campo . ': ' . $mensaje;
                    }
                }
            } else {
                // Texto plano
                $errores[] = $api_obj->errors;
            }

            return [
                'status' => 409,
                'error' => $errores,
                'pak2go' => $api_obj
            ];
        }

        // Caso error
        if (is_object($api_obj) && (property_exists($api_obj, 'error') || property_exists($api_obj, 'message') || property_exists($api_obj, 'code'))) {
            if(property_exists($api_obj, 'error')){
                return [
                    'status' => 409,
                    'error' => $api_obj->error,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'message')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'code')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $code
                ];
            }
        }

        // Si no cumple ninguna estructura conocida
        return [
            'status' => 409,
            'error' => 'Formato de respuesta inesperado',
            'pak2go' => $api_obj
        ];
    }

    public static function _ordenarP2G(
        $rate_id
    ) {

        
        $fields = [
            "rate_id" => $rate_id,
            "reference_number" => "PDF"
        ];

        $fields_json = json_encode($fields);

        // file_put_contents('log_guias.txt', print_r($fields_json, true), FILE_APPEND);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_P2G . static::$path_P2G . "/labels");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token token=" . static::$token_P2G,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_json);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return [
                'status' => 409,
                'error' => 'Error al conectar con Pak2Go',
                'pak2go' => $err
            ];
        }

        $api_obj = json_decode($response);

        file_put_contents('log_guias.txt', print_r($api_obj, true), FILE_APPEND);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 409,
                'error' => 'Error al decodificar JSON: ' . json_last_error_msg(),
                'pak2go' => $response
            ];
        }

        // Caso exitoso: contiene `data`
        if (is_object($api_obj) && property_exists($api_obj, 'data')) {
            return [
                'status' => 200,
                'pak2go' => $api_obj
            ];
        }

        // Caso de error con campo `errors` simple o anidado
        if (is_object($api_obj) && property_exists($api_obj, 'errors')) {
            $errores = [];

            if (is_array($api_obj->errors)) {
                // Ej: { "errors": { "zip": ["mensaje"] } }
                $errores = $api_obj->errors;
            } else if (is_object($api_obj->errors)) {
                // Convertimos objetos anidados a array de errores legibles
                foreach ($api_obj->errors as $campo => $mensaje) {
                    if (is_array($mensaje)) {
                        $errores[] = $campo . ': ' . implode(', ', $mensaje);
                    } elseif (is_object($mensaje)) {
                        foreach ($mensaje as $subcampo => $detalle) {
                            $errores[] = "$campo.$subcampo: " . implode(', ', $detalle);
                        }
                    } else {
                        $errores[] = $campo . ': ' . $mensaje;
                    }
                }
            } else {
                // Texto plano
                $errores[] = $api_obj->errors;
            }

            return [
                'status' => 409,
                'error' => $errores,
                'pak2go' => $api_obj
            ];
        }

        // Caso error
        if (is_object($api_obj) && (property_exists($api_obj, 'error') || property_exists($api_obj, 'message') || property_exists($api_obj, 'code'))) {
            if(property_exists($api_obj, 'error')){
                return [
                    'status' => 409,
                    'error' => $api_obj->error,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'message')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'code')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $code
                ];
            }
        }

        // Si no cumple ninguna estructura conocida
        return [
            'status' => 409,
            'error' => 'Formato de respuesta inesperado',
            'pak2go' => $api_obj
        ];
    }

    public static function _cancelarP2G(
        $tracking_number
    ) {

        
        $fields = [
            "tracking_number" => $tracking_number,
            "reason" => "Cancelara debido a datos erróneos."
        ];

        $fields_json = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_P2G . static::$path_P2G . "/cancel_label_requests");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token token=" . static::$token_P2G,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_json);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return [
                'status' => 409,
                'error' => 'Error al conectar con Pak2Go',
                'pak2go' => $err
            ];
        }

        $api_obj = json_decode($response);

        // file_put_contents('log_guias.txt', print_r($api_obj, true), FILE_APPEND);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 409,
                'error' => 'Error al decodificar JSON: ' . json_last_error_msg(),
                'pak2go' => $response
            ];
        }

        // Caso exitoso: contiene `data`
        if (is_object($api_obj) && property_exists($api_obj, 'data')) {
            return [
                'status' => 200,
                'pak2go' => $api_obj
            ];
        }

        // Caso de error con campo `errors` simple o anidado
        if (is_object($api_obj) && property_exists($api_obj, 'errors')) {
            $errores = [];

            if (is_array($api_obj->errors)) {
                // Ej: { "errors": { "zip": ["mensaje"] } }
                $errores = $api_obj->errors;
            } else if (is_object($api_obj->errors)) {
                // Convertimos objetos anidados a array de errores legibles
                foreach ($api_obj->errors as $campo => $mensaje) {
                    if (is_array($mensaje)) {
                        $errores[] = $campo . ': ' . implode(', ', $mensaje);
                    } elseif (is_object($mensaje)) {
                        foreach ($mensaje as $subcampo => $detalle) {
                            $errores[] = "$campo.$subcampo: " . implode(', ', $detalle);
                        }
                    } else {
                        $errores[] = $campo . ': ' . $mensaje;
                    }
                }
            } else {
                // Texto plano
                $errores[] = $api_obj->errors;
            }

            return [
                'status' => 409,
                'error' => $errores,
                'pak2go' => $api_obj
            ];
        }

        // Caso error
        if (is_object($api_obj) && (property_exists($api_obj, 'error') || property_exists($api_obj, 'message') || property_exists($api_obj, 'code'))) {
            if(property_exists($api_obj, 'error')){
                return [
                    'status' => 409,
                    'error' => $api_obj->error,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'message')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'code')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $code
                ];
            }
        }

        // Si no cumple ninguna estructura conocida
        return [
            'status' => 409,
            'error' => 'Formato de respuesta inesperado',
            'pak2go' => $api_obj
        ];
    }

    public static function _rastrearP2G(
        $tracking_number
    ) {

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_P2G . static::$path_P2G . "/trackings/". $tracking_number);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token token=" . static::$token_P2G,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        // curl_setopt($ch, CURLOPT_POST, true);
        // curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_json);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return [
                'status' => 409,
                'error' => 'Error al conectar con Pak2Go',
                'pak2go' => $err
            ];
        }

        $api_obj = json_decode($response);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 409,
                'error' => 'Error al decodificar JSON: ' . json_last_error_msg(),
                'pak2go' => $response
            ];
        }

        // Caso exitoso: contiene `tracking_number`
        if (is_object($api_obj) && property_exists($api_obj, 'tracking_number')) {
            return [
                'status' => 200,
                'pak2go' => $api_obj
            ];
        }

        // Caso de error con campo `errors` simple o anidado
        if (is_object($api_obj) && property_exists($api_obj, 'errors')) {
            $errores = [];

            if (is_array($api_obj->errors)) {
                // Ej: { "errors": { "zip": ["mensaje"] } }
                $errores = $api_obj->errors;
            } else if (is_object($api_obj->errors)) {
                // Convertimos objetos anidados a array de errores legibles
                foreach ($api_obj->errors as $campo => $mensaje) {
                    if (is_array($mensaje)) {
                        $errores[] = $campo . ': ' . implode(', ', $mensaje);
                    } elseif (is_object($mensaje)) {
                        foreach ($mensaje as $subcampo => $detalle) {
                            $errores[] = "$campo.$subcampo: " . implode(', ', $detalle);
                        }
                    } else {
                        $errores[] = $campo . ': ' . $mensaje;
                    }
                }
            } else {
                // Texto plano
                $errores[] = $api_obj->errors;
            }

            return [
                'status' => 409,
                'error' => $errores,
                'pak2go' => $api_obj
            ];
        }

        // Caso error
        if (is_object($api_obj) && (property_exists($api_obj, 'error') || property_exists($api_obj, 'message') || property_exists($api_obj, 'code'))) {
            if(property_exists($api_obj, 'error')){
                return [
                    'status' => 409,
                    'error' => $api_obj->error,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'message')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $api_obj
                ];
            }else if(property_exists($api_obj, 'code')){
                return [
                    'status' => 409,
                    'error' => $api_obj->message,
                    'pak2go' => $code
                ];
            }
        }

        // Si no cumple ninguna estructura conocida
        return [
            'status' => 409,
            'error' => 'Formato de respuesta inesperado',
            'pak2go' => $api_obj
        ];
    }
    

}
