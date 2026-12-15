<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiMiEnvioTrait
{
    //produccion
    private static $base_url_ME = "https://production.mienvio.mx";
    private static $path_ME = "/api";
    private static $token_ME = "guj9LMS0QcVyEIETIZXodlu1I35MKxrHdK5ChWr76Zyr8fJ8JH6viWkaa25c";
    //token Freddy
    //private static $token_ME = "bpI560lyUBGKcmuhBUA5y8P3gxffA6cwVXt5TNgrY1414mF0iyOdMjFRr7c2";
    //pruebas
    // private static $base_url_ME = "https://dev-sandbox.mienvio.mx";
    // private static $path_ME = "/api";
    // private static $token_ME = "61FRm1k1Wxijm33K8HcWnpSy8XdcDSNktELkidhHc9cH0IEWvnZ3GCKTsvOy";


    public static function _getApiMiEnvio()
    {
        //Produccion
        return [
            'base_url_ME'=>static::$base_url_ME,
            'path_ME'=>static::$path_ME,
            'token_ME'=>static::$token_ME,
        ];
        
    }

    public static function _zipcodesME($country, $code)
    {
        //$country = $request->input('country');

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/zipcodes/".$code."?country=".$country);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    //Crea un envío de tipo cotización
    public static function _shipmentsGenericoME (
        $weight, $length,
        $height, $width,
        $zipcode_from, $zipcode_to
    )
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_purpose" => 'QUOTE',
            "country_from" => 'MX',
            "country_to" => 'MX',
            "weight" => $weight,
            "length" => $length,
            "height" => $height,
            "width" => $width,
            "source_type" => 'web_portal',
            "zipcode_from" => $zipcode_from,
            "zipcode_to" => $zipcode_to,

            /*"from_rfc" => "AUMA9101171B4",
            "from_fiscal_name" => "goopy",
            "from_fiscal_address" => "Av central Ext. 111, Los Pinos, Tulancingo de Bravo, Hidalgo, 43612",
            "to_rfc" => "XAXX010101000",
            "to_fiscal_name" => "mi empresa",
            "to_fiscal_address" => "Cerrada, Zapotlan de Allende, Tulancingo de Bravo, Hidalgo, 43688",
            "product_fiscal_code" => "53102903",
            "package_fiscal_code" => "SET"*/
                       
        ); 
           
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/shipments");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }


    //shipmentsRates
    public function _cotizarME($quote_shipment_id)
    {

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/shipments/".$quote_shipment_id."/rates");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    //Crear dirección de origen y destino
    public function _addressesME(
        $name,$street,$street2,$reference,$zipcode,
        $alias,$email,$phone
    )
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_type" => "PURCHASE",
            //"object_type" => "FISCAL",

            "name" => $name,
            "street" => $street,//calle num_exterior
            "street2" => $street2,//colonia
            "reference" => $reference,
            "zipcode" => $zipcode,
            "alias" => $alias,
            "email" => $email,
            "phone" => $phone,
            "_level_1" => null,

            //"country" => "MX",
            //"rfc" => $request->input('rfc'),
               
        ); 

            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/addresses");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    //Crea un envío de tipo cotización
    public function _shipmentsME(
        $address_from,$address_to,
        $declared_value,$weight,
        $length,$height,
        $width,$qty,
        $description
    )
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_purpose" => "QUOTE",
            "address_from" => $address_from,
            "address_to" => $address_to,
            "declared_value" => $declared_value,
            "weight" => $weight,
            "length" => $length,
            "height" => $height,
            "width" => $width,
            "qty" => $qty,
            "description" => $description,

            /*"from_rfc" => "AUMA9101171B4",
            "from_fiscal_name" => "goopy",
            "from_fiscal_address" => "Av central Ext. 111, Los Pinos, Tulancingo de Bravo, Hidalgo, 43612",
            "to_rfc" => "XAXX010101000",
            "to_fiscal_name" => "mi empresa",
            "to_fiscal_address" => "Cerrada, Zapotlan de Allende, Tulancingo de Bravo, Hidalgo, 43688",
            "product_fiscal_code" => "53102903",
            "package_fiscal_code" => "SET"*/
                       
        ); 
           
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/shipments");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    public function _shipmentsRatesME($quote_shipment_id)
    {

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/shipments/".$quote_shipment_id."/rates");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    //Asignar la tarifa a envio
    public function _shipmentsPutME($rate_id, $quote_shipment_id)
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_purpose" => "PURCHASE",
            "rate" => $rate_id,

            /*"from_rfc" => "AUMA9101171B4",
            "from_fiscal_name" => "goopy",
            "from_fiscal_address" => "Av central Ext. 111, Los Pinos, Tulancingo de Bravo, Hidalgo, 43612",
            "to_rfc" => "XAXX010101000",
            "to_fiscal_name" => "mi empresa",
            "to_fiscal_address" => "Cerrada, Zapotlan de Allende, Tulancingo de Bravo, Hidalgo, 43688",
            "product_fiscal_code" => "53102903",
            "package_fiscal_code" => "SET"*/
               
        ); 
           
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL,
         static::$base_url_ME.static::$path_ME."/shipments/".$quote_shipment_id."?object_purpose=PURCHASE&rate=".$request->input('rate_id'));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
            //"Content-Type: application/x-www-form-urlencoded; charset=utf-8",
            //"Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_PUT, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return[
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    //Crear una compra
    public function _purchasesME($quote_shipment_id)
    {
             
        //Armando la peticion cURL

        $fields = array(
            "shipments" => array(
                $request->input('quote_shipment_id'),
            ),
            "payment" => array(
                'provider' => 'wallet',
            ),
               
        ); 
           
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/purchases");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {

                if (property_exists($mi_envio_obj, 'errors')) {
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->errors,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }else{
                    if (!property_exists($mi_envio_obj, 'error')) {

                        return [
                            'status'=>200,
                            'mi_envio'=>$mi_envio_obj
                        ];

                    }else{
                        return [
                            'status'=>409,
                            'error'=>$mi_envio_obj->error->message,
                            'mi_envio'=>$mi_envio_obj
                        ];
                    }   
                }
                

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    public function _getPurchaseME($purchase_id)
    {

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_ME.static::$path_ME."/purchases/".$purchase_id);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".static::$token_ME,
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
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return [
                        'status'=>200,
                        'mi_envio'=>$mi_envio_obj
                    ];

                }else{
                    return [
                        'status'=>409,
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ];
            }
                  
          
        }  

    }

    

}
