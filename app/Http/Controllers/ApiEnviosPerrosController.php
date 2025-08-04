<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use App\Http\Traits\UtilitiesTrait;

class ApiEnviosPerrosController extends Controller
{
 
    //produccion
    public $base_url = "https://app.enviosperros.com";
    public $path = "/api/v1";
    public $token = "TZjxibON471qfGD7Zp7zCa5K4XnXr0nyl17HRU1Y";
    //pruebas
    // public $base_url = "https://staging-app.enviosperros.com";
    // public $path = "/api/v1";
    // public $token = "fLc5N47y8j5VcsFNn2IwOV4KZjcowE2KTjzHPQXC";

    use UtilitiesTrait;

    public function shippingRates1(Request $request)
    {
        $fields = array(
            "depth" => "11",
            "width" => "11",
            "height" => "11",
            "weight" => "20",
            "origin" => array(
                'codePostal' => "72260",
            ), 
            "destination" => array(
                'codePostal' => "64210",
            ),    
        );

        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://staging-app.enviosperros.com/api/v1/shipping/rates",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            /*CURLOPT_POSTFIELDS => '{
                "depth":"11",
                "width":"11",
                "height":"11",
                "weight":"20",
                "origin":{
                "codePostal":"72260"
                },
                "destination":{
                "codePostal":"64210"
                }
            }',*/
            CURLOPT_POSTFIELDS => $fields,
           CURLOPT_HTTPHEADER => [
                "Authorization: Bearer 1ZVuXHouo7LsHVTpP7aiIZ9soWNS91FhjORkXelj",
                "Content-Type: application/json"
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            echo "cURL Error #:" . $err;
        } else {
            echo $response;
        }

    }


    public function shippingRates(Request $request)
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
            "api_token" => $this->token,
            "depth" => $request->input('depth'),
            "width" => $request->input('width'),
            "height" => $request->input('height'),
            "weight" => $request->input('weight'),
            "origin" => array(
                "codePostal" => $request->input('origin_codePostal'),
            ), 
            "destination" => array(
                "codePostal" => $request->input('destination_codePostal'),
            ),    
        ); 

            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/shipping/rates");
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
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return response()->json(['envios_perros'=>$envios_perros_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function orders(Request $request)
    {
             
        //Armando la peticion cURL
        /*$fields = array(  
           "deliveryType"=>"ESTAFETA_EXPRESS",
           "packageSize"=>
                array(
                   "type"=>"Sobre",
                   "depth"=>"2",
                   "width"=>"2",
                   "height"=>"2",
                   "weight"=>"1",
                   "description"=>"papeles"
                ), 
           "origin"=>
               array(
                   "company_origin"=>"Eviosperros",
                   "street_origin"=>"Eje Central Lázaro Cárdenas ",
                   "interior_number_origin"=>"",
                   "outdoor_number_origin"=>"2",
                   "zip_code_origin"=>"06000",
                   "neighborhood_origin"=>"Madero",
                   "city_origin"=>"Cuauhtémoc",
                   "state_origin"=>"Ciudad de México",
                   "references_origin"=>"porton blanco",
                   "name_origin"=>"Alex Lora",
                   "email_origin"=>"ejemplo@gmail.com",
                   "phone_origin"=>"2291234567",
                   "save_origin"=>"false"
                    
               ),
            "destination"=> 
                array(
                   "company_dest"=>"Test company",
                   "street_dest"=>"Dr José Ma. Coss",
                   "interior_number_dest"=>"",
                   "outdoor_number_dest"=>"445",
                   "zip_code_dest"=>"64000",
                   "neighborhood_dest"=>"Calle diego montemayor",
                   "city_dest"=>"Nuevo León",
                   "state_dest"=>"Monterrey",
                   "references_dest"=>"puerta negra",
                   "name_dest"=>"Gabriel García Márquez",
                   "email_dest"=>"ejemplo@gmail.com",
                   "phone_dest"=>"2291234569",
                   "save_dest"=>"false",
                    "ocurre"=>"false"
               )
        );*/

        $valor_mercancia = floatval($request->input('valor_mercancia'));


        $fields = array(  
           "deliveryType"=>$request->input('deliveryType'),
           "packageSize"=>
                array(
                    "type"=>$request->input('type'),
                    "depth" => $request->input('depth'),
                    "width" => $request->input('width'),
                    "height" => $request->input('height'),
                    "weight" => $request->input('weight'),
                    "description"=>$request->input('description'),
                    "claveProdServ"=>$request->input('claveProdServ'),
                    "descripcion_producto" => $request->input('descripcion_producto'),
                    "clave_unidad" => $request->input('clave_unidad'),
                    "nombre_unidad" => $request->input('nombre_unidad'),
                    "valor_mercancia" => $valor_mercancia 

                ), 
           "origin"=>
               array(
                   "company_origin"=>$request->input('company_origin'),
                   "street_origin"=>$request->input('street_origin'),
                   "interior_number_origin"=>$request->input('interior_number_origin'),
                   "outdoor_number_origin"=>$request->input('outdoor_number_origin'),
                   "zip_code_origin"=>$request->input('zip_code_origin'),
                   "neighborhood_origin"=>$request->input('neighborhood_origin'),
                   "city_origin"=>$request->input('city_origin'),
                   "state_origin"=>$request->input('state_origin'),
                   "references_origin"=>$request->input('references_origin'),
                   "name_origin"=>$request->input('name_origin'),
                   "email_origin"=>$request->input('email_origin'),
                   "phone_origin"=>$request->input('phone_origin'),
                   "save_origin"=>$request->input('save_origin'),
                   "rfc_origin"=>$request->input('rfc_origin')
                    
               ),
            "destination"=> 
                array(
                   "company_dest"=>$request->input('company_dest'),
                   "street_dest"=>$request->input('street_dest'),
                   "interior_number_dest"=>$request->input('interior_number_dest'),
                   "outdoor_number_dest"=>$request->input('outdoor_number_dest'),
                   "zip_code_dest"=>$request->input('zip_code_dest'),
                   "neighborhood_dest"=>$request->input('neighborhood_dest'),
                   "city_dest"=>$request->input('city_dest'),
                   "state_dest"=>$request->input('state_dest'),
                   "references_dest"=>$request->input('references_dest'),
                   "name_dest"=>$request->input('name_dest'),
                   //"email_dest"=>$request->input('email_dest'),
                   "email_dest"=>'tonii.jaam@gmail.com',
                   "phone_dest"=>$request->input('phone_dest'),
                   "save_dest"=>$request->input('save_dest'),
                   "ocurre"=>$request->input('ocurre'),
                   "rfc_dest"=>$request->input('rfc_dest'),
                   "notify_email_dest"=>false
               )
        );

        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        // return response()->json(['fields1'=>$fields1,
        //     'fields'=>$fields], 200);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/orders");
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

            $newError=\App\Error::create([
                'msg'=>'Error al conectar con Envios Perros',
                'deliveryType'=>$request->input('deliveryType'),
                'valor_mercancia'=>$valor_mercancia,
                'data'=>$err,
            ]);

            //echo "cURL Error #:" . $err;
            return response()->json([
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return response()->json(['envios_perros'=>$envios_perros_obj], 200);

                }else{

                    $newError=\App\Error::create([
                        'msg'=>'Error en el response',
                        'deliveryType'=>$request->input('deliveryType'),
                        'valor_mercancia'=>$valor_mercancia,
                        'data'=>$response,
                    ]);

                    return response()->json([
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ], 409);
                }

                
            }else{

                $newError=\App\Error::create([
                    'msg'=>'Sin respuesta',
                    'deliveryType'=>$request->input('deliveryType'),
                    'valor_mercancia'=>$valor_mercancia,
                    'data'=>$response,
                ]);

                return response()->json([
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ], 409);
            }
          
        }  

    }

    public function cancelOrder(Request $request)
    {
        $reference = $request->input('reference');

        // $data = '{ "referens":["'.$reference.'"] }';
        // return $data;

        $fields = array(  
           "referens"=>array($reference),
        );
             
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/cancel/order");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$this->token,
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
            return response()->json([
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (!property_exists($envios_perros_obj, 'error')) {

                    return response()->json(['envios_perros'=>$envios_perros_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$envios_perros_obj->error,
                        'envios_perros'=>$envios_perros_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function guideOrder(Request $request)
    {
        $reference = $request->input('reference');

        // $data = '{ "referens":["'.$reference.'"] }';
        // return $data;

        $fields = array(  
           "reference"=>$reference,
        );
             
        $fields = json_encode($fields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url.$this->path."/guide/order?reference=".$reference);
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
                'error'=>'Error al conectar con Envios Perros',
                'envios_perros'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $envios_perros_obj = json_decode($response);

            if ($envios_perros_obj) {
                if (is_array($envios_perros_obj)) {

                    return response()->json(['envios_perros'=>$envios_perros_obj], 200);

                }else{
                    if (property_exists($envios_perros_obj, 'error')) {
                        return response()->json([
                            'error'=>$envios_perros_obj->error,
                            'envios_perros'=>$envios_perros_obj
                        ], 409);  
                    }else{
                        return response()->json([
                            'error'=>'Error',
                            'envios_perros'=>$envios_perros_obj
                        ], 409);    
                    }
                    
                }

                
            }else{
                return response()->json([
                    'error'=>'Sin respuesta',
                    'envios_perros'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function zonasextendidasNumero($numero)
    {
             
        //Armando la peticion cURL
        $fields = "numero=".$numero;
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://zonasextendidas.com/consultarGuia.php");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/x-www-form-urlencoded",
            
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return response()->json([
                'error'=>'Error al conectar con zonasextendidas',
                'zonasextendidas'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            //$paypal_obj = json_decode($response);

            return response()->json(['zonasextendidas'=>$response], 200);
                  
          
        }  

    }

    public function zonasextendidasValores($valores)
    {
             
        //Armando la peticion cURL
        $fields = $valores;
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://zonasextendidas.com/consultarGuia.php?".$valores);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/x-www-form-urlencoded",
            
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        //curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return response()->json([
                'error'=>'Error al conectar con zonasextendidas',
                'zonasextendidas'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $zonasextendidas_obj = json_decode($response);

            return response()->json(['zonasextendidas'=>$zonasextendidas_obj], 200);
                  
          
        }  

    }

  
}
