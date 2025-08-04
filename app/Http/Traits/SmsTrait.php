<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait SmsTrait
{
    
    public static function _smsMasivos($password, $number)
    {
        $mensaje = "Hola, te damos la bienvenida a INTERNOW, tu clave de acceso es ".$password;
        
        //Armando la peticion cURL
        $fields = array(
            //'message' => $request->input('message'),
            'message' => $mensaje,
            'numbers' => $number,
            'country_code' => 52
        );

        //$data = "phone=".$phone."&body=".$body;
            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.smsmasivos.com.mx/sms/send");
        /* curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/x-www-form-urlencoded",
            )); */
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'apikey: e4f8c59d5b64c7746a5e0edd699687484348ec63',
            'Content-Type: application/json; charset=utf-8',
            ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        /* $conekta = json_decode($response);

        if (property_exists($conekta, 'id')) {
            return $conekta->id;
        }else{
            return 0;
        } */

        return $response;
    }

    

}
