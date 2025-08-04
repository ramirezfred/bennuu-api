<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\TeacelTrait;

class ApiTaecelController extends Controller
{
    use TeacelTrait;
    
    public function getKey()
    {
        return $this->getTeacel();
    }

    public function getProductsA()
    {

        //Armando la peticion cURL
        /* $fields = array(
            'key' => $this->key,
            'nip' => $this->nip
        ); */
        /* $fields = array(
            'key' => '1dd5ef27813a8c0c6d2716c1dbfba2b3',
            'nip' => 'c707d52b68eadec72342d3fb97205041'
        ); */

        //$fields = "key=".$this->key."&nip=".$this->nip;
        $fields = "key=1dd5ef27813a8c0c6d2716c1dbfba2b3&nip=c707d52b68eadec72342d3fb97205041";
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        //curl_setopt($ch, CURLOPT_URL, $this->api_url.'/getProducts');
        curl_setopt($ch, CURLOPT_URL, 'https://taecel.com/app/api'.'/getProducts');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/x-www-form-urlencoded",
            "XDEBUG_SESSION: XDEBUG_ECLIPSE"
            )); 
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, TRUE);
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

    public function getProductsB()
    {

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://taecel.com/app/api/getProducts',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => 'key=25d55ad283aa400af464c76d713c07ad&nip=25d55ad283aa400af464',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/x-www-form-urlencoded'
        ),
        CURLOPT_HEADER => true,
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        return $response;

    }

    public function getProductsC()
    {
        return $this->SendRequest(
            'https://taecel.com/app/api/getProducts',
            '25d55ad283aa400af464c76d713c07ad',
            '25d55ad283aa400af464');

        //Armando la peticion cURL
        /* $fields = array(
            'key' => $this->key,
            'nip' => $this->nip
        ); */
        $fields = array(
            'key' => '1dd5ef27813a8c0c6d2716c1dbfba2b3',
            'nip' => 'c707d52b68eadec72342d3fb97205041'
        );

        //$fields = "key=".$this->key."&nip=".$this->nip;
        //$fields = "key=1dd5ef27813a8c0c6d2716c1dbfba2b3&nip=c707d52b68eadec72342d3fb97205041";
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        //curl_setopt($ch, CURLOPT_URL, $this->api_url.'/getProducts');
        curl_setopt($ch, CURLOPT_URL, 'https://taecel.com/app/api'.'/getProducts');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/x-www-form-urlencoded"/* ,
            "XDEBUG_SESSION: XDEBUG_ECLIPSE" */
            )); 
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, TRUE);
        //curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        //curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        curl_setopt($ch, CURLOPT_ENCODING , '');
        curl_setopt($ch, CURLOPT_MAXREDIRS , 10);
        curl_setopt($ch, CURLOPT_TIMEOUT , 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION , TRUE);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION , CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST  , 'POST');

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

  

    public function SendRequest($url, $key, $nip, $parametros = null, $timeout = 5){
		$postfields = 'key='.$key.'&nip='.$nip;
		if($parametros != null){
			foreach ($parametros as $keyp => $parametro) {
				$postfields .= '&'.$keyp.'='.$parametro;
			}	
		}
		$ch = curl_init();
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_URL,$url);
		curl_setopt($ch, CURLOPT_POST, TRUE);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $postfields);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
		curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HEADER, TRUE);
		$response = curl_exec ($ch);
		curl_close ($ch);
		return $response;
	}
}
