<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiEmissaryTrait
{
    private static $base_url = "https://emissaryapi.azurewebsites.net";
    private static $path = "/api";


    public static function _getApiEmissary()
    {
        //Produccion
        return [
            'base_url'=>static::$base_url,
            'path'=>static::$path,
        ];
        
    }

    public static function getToken()
    {
        //Armando la peticion cURL
        $fields = array(
            "email" => "Tonii.jaam@gmail.com",
            "password" => "antonio1991",
        ); 
           
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url.static::$path."/Auth/Token");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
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
            return 0;
        } else {

            $emissary_obj = json_decode($response);

            if ($emissary_obj) {
                if (is_array($emissary_obj)) {
                    return 0;
                }else{
                    return $emissary_obj->token;
                }
            }else{
                return 0;
            }
        }  
    }

    public static function _quoteEmi(
        $zipCodeS, $zipCodeR,
        $length, $width, $height, $weight,
        $insuredValue=0
    )
    {

        $token = static::getToken();

        if ($token === 0) {
            return [
                'status'=>409,
                'error'=>'Error al autenticar',
                'token'=>$token
            ];
        }
             
        //Armando la peticion cURL
        /*$fields = array(
            "cashOnDelivery" => true,
            "cashOnDeliveryAmount" => 0,
            "sender" => array(
                'zipCode' => "43612",
                'country' => "MX",
            ),
            "receiver" => array(
                'zipCode' => "45645",
                'country' => "MX",
            ),
            "packages" => array(
                array(
                'length' => 1, 
                'width' => 1,
                'height' => 1,
                'weight' => 1,
                'insuredValue' => 0,
                )
            )
        );*/

        $fields = array(
            "cashOnDelivery" => false,
            "cashOnDeliveryAmount" => 0,
            "sender" => array(
                'zipCode' => strval($zipCodeS),
                'country' => "MX",
            ),
            "receiver" => array(
                'zipCode' => strval($zipCodeR),
                'country' => "MX",
            ),
            "packages" => array(
                array(
                'length' => intval($length), 
                'width' => intval($width),
                'height' => intval($height),
                'weight' => intval($weight),
                'insuredValue' => intval($insuredValue),
                )
            )
        ); 
           
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url.static::$path."/Shipping/Quote");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$token,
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
                'error'=>'Error al conectar con Emissary',
                'emissary'=>$err
            ];
        } else {

            $emissary_obj = json_decode($response);

            if ($emissary_obj) {

                if (is_array($emissary_obj)) {

                    if ($emissary_obj[0]=="No se encontraron servicios disponibles") {
                       return [
                            'status'=>409,
                            'error'=>'No se encontraron servicios disponibles',
                            'emissary'=>$emissary_obj
                        ];
                    }else if ($emissary_obj[0]=="No rates were found.") {
                       return [
                            'status'=>409,
                            'error'=>'No rates were found.',
                            'emissary'=>$emissary_obj
                        ];
                    }else if (!property_exists($emissary_obj[0], 'carrierID')) {
                        return [
                            'status'=>409,
                            'error'=>'Error al consultar los servicios',
                            'emissary'=>$emissary_obj
                        ];
                    }else{
                        return [
                            'status'=>200,
                            'emissary'=>$emissary_obj
                        ];   
                    }

                }else{
                    return [
                        'status'=>409,
                        'error'=>'Error al consultar los servicios',
                        'emissary'=>$emissary_obj
                    ];
                }

            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'emissary'=>$response
                ];
            }
        }  

    }

    public static function _shippingEmi(
        $carrierID, $shippingMethodID, 

        $rFCS, $nameS, $emailS, $phoneS, $zipCodeS, $stateS, $cityS, $suburbS, $streetAndNumberS, $referenceS,  

        $rFCR, $nameR, $emailR, $phoneR, $zipCodeR, $stateR, $cityR, $suburbR, $streetAndNumberR, $referenceR, 
        
        $length, $width, $height, $weight,
        $content, $insuredValue,
        $consignmentNoteClassCode, $claveUnidad, $quantity 
    )
    {

        $token = static::getToken();

        if ($token === 0) {
            return [
                'status'=>409,
                'error'=>'Error al autenticar',
                'token'=>$token
            ];
        }
             
        //Armando la peticion cURL

        $fields = array(
            "carrierID" => intval($carrierID),
            "shippingMethodID" => intval($shippingMethodID),
            "sender" => array(
                'rFC' => strval($rFCS),
                'name' => strval($nameS),
                'email' => strval($emailS),
                'phone' => strval($phoneS),
                'zipCode' => strval($zipCodeS),
                'country' => "MX",
                'state' => strval($stateS),
                'city' => strval($cityS),
                'claveMunicipio' => null,
                'suburb' => strval($suburbS),
                'claveLocalidad' => null,
                'streetAndNumber' => strval($streetAndNumberS),
                'reference' => strval($referenceS),
            ),
            "receiver" => array(
                'rFC' => strval($rFCR),
                'name' => strval($nameR),
                'email' => strval($emailR),
                'phone' => strval($phoneR),
                'zipCode' => strval($zipCodeR),
                'country' => "MX",
                'state' => strval($stateR),
                'city' => strval($cityR),
                'claveMunicipio' => null,
                'suburb' => strval($suburbR),
                'claveLocalidad' => null,
                'streetAndNumber' => strval($streetAndNumberR),
                'reference' => strval($referenceR),
            ),
            "packages" => array(
                array(
                'length' => intval($length), 
                'width' => intval($width),
                'height' => intval($height),
                'weight' => intval($weight),
                'content' => strval($content),
                'insuredValue' => intval($insuredValue),
                'consignmentNoteClassCode' => strval($consignmentNoteClassCode),
                'claveUnidad' => strval($claveUnidad),
                'quantity' => intval($quantity),
                )
            ),
            "commodities" => null,
        ); 
           
        $fields = json_encode($fields);

        //return $fields;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url.static::$path."/Shipping");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$token,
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
                'error'=>'Error al conectar con Emissary',
                'emissary'=>$err
            ];
        } else {

            $emissary_obj = json_decode($response);

            if ($emissary_obj) {

                if (is_array($emissary_obj)) {

                    return [
                        'status'=>409,
                        'error'=>$emissary_obj[0],
                        'emissary'=>$emissary_obj
                    ];

                }else{
                    if (!property_exists($emissary_obj, 'id')) {
                        return [
                            'status'=>409,
                            'error'=>'Error al generar la guia',
                            'emissary'=>$emissary_obj
                        ];
                    }else{
                        return [
                            'status'=>200,
                            'emissary'=>$emissary_obj
                        ]; 
                    }  
                }

            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'emissary'=>$response
                ];
            }
        }  

    }

    public static function _shippingCancelEmi($shipping_id)
    {

        $token = static::getToken();

        if ($token === 0) {
            return [
                'status'=>409,
                'error'=>'Error al autenticar',
                'token'=>$token
            ];
        }
             
        //Armando la peticion cURL

        $fields = array(
        ); 
           
        $fields = json_encode($fields);

        //return $fields;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url.static::$path."/Shipping/".$shipping_id);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$token,
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Emissary',
                'emissary'=>$err
            ];
        } else {

            $emissary_obj = json_decode($response);

            if ($emissary_obj) {

                if (is_array($emissary_obj)) {

                    return [
                        'status'=>409,
                        'error'=>$emissary_obj[0],
                        'emissary'=>$emissary_obj
                    ];

                }else{
                    if (!property_exists($emissary_obj, 'id')) {
                        return [
                            'status'=>409,
                            'error'=>'Error al cancelar la guia',
                            'emissary'=>$emissary_obj
                        ];
                    }else{
                        return [
                            'status'=>200,
                            'emissary'=>$emissary_obj
                        ]; 
                    }  
                }

            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'emissary'=>$response
                ];
            }
        }  

    }

    

}
