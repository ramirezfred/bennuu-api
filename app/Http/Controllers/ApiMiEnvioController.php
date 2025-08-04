<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use App\Http\Traits\UtilitiesTrait;

class ApiMiEnvioController extends Controller
{
    //produccion
    public $base_url = "https://production.mienvio.mx";
    public $path = "/api";
    public $token = "guj9LMS0QcVyEIETIZXodlu1I35MKxrHdK5ChWr76Zyr8fJ8JH6viWkaa25c";
    //token Freddy
    //public $token = "bpI560lyUBGKcmuhBUA5y8P3gxffA6cwVXt5TNgrY1414mF0iyOdMjFRr7c2";
    //pruebas
    // public $base_url = "https://dev-sandbox.mienvio.mx";
    // public $path = "/api";
    // public $token = "61FRm1k1Wxijm33K8HcWnpSy8XdcDSNktELkidhHc9cH0IEWvnZ3GCKTsvOy";

    use UtilitiesTrait;

    public function zipcodes(Request $request, $code)
    {
        $country = $request->input('country');

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/zipcodes/".$code."?country=".$country);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    //Crear dirección de origen y destino
    public function addresses(Request $request)
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_type" => "PURCHASE",
            //"object_type" => "FISCAL",

            "name" => $request->input('name'),
            "street" => $request->input('street'),
            "street2" => $request->input('street2'),
            "reference" => $request->input('reference'),
            "zipcode" => $request->input('zipcode'),
            "alias" => $request->input('alias'),
            "email" => $request->input('email'),
            "phone" => $request->input('phone'),
            "_level_1" => $request->input('_level_1'),

            //"country" => "MX",
            //"rfc" => $request->input('rfc'),
               
        ); 

            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/addresses");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    //Crea un envío de tipo cotización
    public function shipments(Request $request)
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_purpose" => "QUOTE",
            "address_from" => $request->input('address_from'),
            "address_to" => $request->input('address_to'),
            "declared_value" => $request->input('declared_value'),
            "weight" => $request->input('weight'),
            "length" => $request->input('length'),
            "height" => $request->input('height'),
            "width" => $request->input('width'),
            "qty" => $request->input('qty'),
            "description" => $request->input('description'),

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
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/shipments");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function shipmentsRates($quote_shipment_id)
    {

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/shipments/".$quote_shipment_id."/rates");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    //Actualizar envío
    public function shipmentsPut(Request $request, $quote_shipment_id)
    {
             
        //Armando la peticion cURL

        $fields = array(
            "object_purpose" => "PURCHASE",
            "rate" => $request->input('rate_id'),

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
         $this->base_url.$this->path."/shipments/".$quote_shipment_id."?object_purpose=PURCHASE&rate=".$request->input('rate_id'));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    //Crear una compra
    public function purchases(Request $request)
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
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/purchases");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {

                if (property_exists($mi_envio_obj, 'errors')) {
                    return response()->json([
                        'error'=>$mi_envio_obj->errors,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }else{
                    if (!property_exists($mi_envio_obj, 'error')) {

                        return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                    }else{
                        return response()->json([
                            'error'=>$mi_envio_obj->error->message,
                            'mi_envio'=>$mi_envio_obj
                        ], 409);
                    }   
                }
                

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function getPurchase($purchase_id)
    {

        /*$fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);*/

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/purchases/".$purchase_id);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Mi Envío',
                'mi_envio'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $mi_envio_obj = json_decode($response);

            if ($mi_envio_obj) {
                if (!property_exists($mi_envio_obj, 'error')) {

                    return response()->json(['mi_envio'=>$mi_envio_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$mi_envio_obj->error->message,
                        'mi_envio'=>$mi_envio_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'mi_envio'=>$response
                ], 409);
            }
                  
          
        }  

    }
}
