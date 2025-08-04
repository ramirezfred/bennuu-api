<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use App\Http\Traits\UtilitiesTrait;

class ApiPayPalController extends Controller
{
    //produccion
    public $base_url = "https://api-m.paypal.com";
    public $access_token = "";
    public $CLIENT_ID = "Ac3Y6r6D4WewfUKd-GPqAkxO-c_9dpFQKqdeg9zHUtPHOOXc5WTY1qA7HmQRE4YQIponVQAsy6JMH05L";
    public $SECRET = "EE7PT0uKvRtNGQ1lqjUotIFI1T15J5taTCCetfHEJ9Ll_8DMIwSwwBIgZCuoQuz6XpCvzRFYnxufnBrZ";

    //pruebas fatima
    // public $base_url = "https://api-m.sandbox.paypal.com";
    // public $access_token = "";
    // public $CLIENT_ID = "AfFHBCxy0pz5KsKnZeNitai5It6AdACp9uuuy1zyALU81SCNgWSav9jWfLc7qApDT78-kP9O9_xMvR6a";
    // public $SECRET = "EMZS_oQe858Q0dn2pg4yS22kTz8tNL0bW8m_KQSKxEynnBjPnwznArZnggK70pdSM2uRp9zA5d8_QidN";

    //pruebas freddy
    // public $base_url = "https://api-m.sandbox.paypal.com";
    // public $access_token = "";
    // public $CLIENT_ID = "AYDm5MoqD21AUPQNoKQSWst_d1L9uB9HuD88Ak_zO_UOBoYKVDvuHtM3vTt7UpFjN0L8vwZ5f0q6J7Ry";
    // public $SECRET = "ENBQEwpfSpjDg3rz6jVtrH2NgGu717f_T2FEBs_i4hIEqimFQM7TKSM2muVcZ989n0lFBrWWn8Rre0z3";

    use UtilitiesTrait;

    public function login()
    {
             
        //Armando la peticion cURL
        $fields = "grant_type=client_credentials";
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url."/v1/oauth2/token");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Accept: application/json",
            "Accept-Language: en_US",
            "Content-Type: application/x-www-form-urlencoded",
            //"Authorization: Basic ".$this->CLIENT_ID.":".$this->SECRET,
            "Authorization: Basic ".base64_encode($this->CLIENT_ID.":".$this->SECRET),
            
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
                'error'=>'Error al conectar con PayPal',
                'paypal'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $paypal_obj = json_decode($response);

            if ($paypal_obj) {
                if (!property_exists($paypal_obj, 'error')) {

                    $this->access_token = $paypal_obj->access_token;

                    return response()->json(['paypal'=>$paypal_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$paypal_obj->error,
                        'paypal'=>$paypal_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Error en Data',
                    'paypal'=>$response
                ], 409);
            }
                  
          
        }  

    }

    public function refund(Request $request, $capture_id)
    {

        $this->login();
             
        //Armando la peticion cURL
        /*$fields = array(       
            "amount" => array(
                "value" => "10.99",
                "currency_code" => "MXN",
            ), 
            //"invoice_id" => "INVOICE-123",
            "note_to_payer" => "Reembolso Goopy",              
        );*/

        $fields = array(
            "amount" => array(
                "value" => $request->input('value'),
                "currency_code" => "MXN",
            ), 
            //"invoice_id" => $request->input('invoice_id'),
            "note_to_payer" => "Reembolso Goopy",  
        );

            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->base_url."/v2/payments/captures/".$capture_id."/refund");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
            "Authorization: Bearer ".$this->access_token,
            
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
                'error'=>'Error al conectar con PayPal',
                'paypal'=>$err
            ], 409);
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $paypal_obj = json_decode($response);

            if ($paypal_obj) {
                if (!property_exists($paypal_obj, 'error')) {

                    return response()->json(['paypal'=>$paypal_obj], 200);

                }else{
                    return response()->json([
                        'error'=>$paypal_obj->error,
                        'paypal'=>$paypal_obj
                    ], 409);
                }

                
            }else{
                return response()->json([
                    'error'=>'Error en Data',
                    'paypal'=>$response
                ], 409);
            }
                  
          
        }  

    }
}
