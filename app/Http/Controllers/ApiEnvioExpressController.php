<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

class ApiEnvioExpressController extends Controller
{
    public $API_Endpoint = "https://rest.envioexpress.com/v1";
    public $Usuario = "tonii.jaam@gmail.com";
    public $Clave = "YdjmhmSF0C";

    public function login()
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->API_Endpoint.'/Login',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario,
            'Clave: '.$this->Clave
          ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (property_exists($envioexpress_obj, 'Error')) {
            return response()->json([
                'error'=>$envioexpress_obj->Mensaje,
                'envioexpress'=>$envioexpress_obj
            ], 409);
        }else{
            return response()->json([
                'envioexpress'=>$envioexpress_obj
            ], 200);
        }
    }

    public function cotizar(Request $request)
    {

        $fields = array(
            'alto' => 25,
            'ancho' => 1,
            'largo' => 30,
            'peso' => 1,
            'descripcion' => "Sobre contactos",
            'valor' => 1500.00,
            'seguro' => false,
            'recoleccion' => false,
            'calleD' => "PINOS",
            'numeroD' => "05",
            'coloniaD' => "ARTESANOS",
            'cpD' => "44200",
            'calleR' => "EJIDO POPOCATL",
            'numeroR' => "25",
            'coloniaR' => "SANTIAGO SUR",
            'cpR' => "08800",
        );

        /*$fields = array(
            'alto' => $request->input('alto'),
            'ancho' => $request->input('ancho'),
            'largo' => $request->input('largo'),
            'peso' => $request->input('peso'),
            'descripcion' => $request->input('descripcion'),
            'valor' => $request->input('valor'),
            'seguro' => false,
            'recoleccion' => false,
            'calleD' => $request->input('calleD'),
            'numeroD' => $request->input('numeroD'),
            'coloniaD' => $request->input('coloniaD'),
            'cpD' => $request->input('cpD'),
            'calleR' => $request->input('calleR'),
            'numeroR' => $request->input('numeroR'),
            'coloniaR' => $request->input('coloniaR'),
            'cpR' => $request->input('cpR'),
        );*/
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->API_Endpoint.'/CotizarNacional',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario,
            'Clave: '.$this->Clave
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return response()->json([
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ], 409);
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return response()->json([
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return response()->json([
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else{
                return response()->json([
                    'envioexpress'=>$envioexpress_obj
                ], 200);
            }

        }
    }

    public function guia(Request $request)
    {

        /*$fields = array(
            "codigoServicio"=> "QUVnZ2c0NUlGK0hqN3RMN0MwZWREUHhWV25TNEdLaTlTRWJuRUVmcitISXZpUmlReFZBTUZvZ3VsOVFzUWtVRlVteEE5QlgrcEZMenV2SGFVREk2VWpMSE85ZktQTkhKUmhGTkgwSnRqSmdVR05zblRha1E3dURDTjVwK0h3Skk0ZmlIZDZVZXlNU0pTKzErNTlyOWVBN1VBaFNjVDFWNTQ2ZUYyd2FsdGFMNWFJemFiazNlMzN3cHF4V2l4Mi80Zlg0Nk4zS1ZpV3VEZDVVWGFRaW5UVjY3TWJ6TWdRRytSN0RkeEo3UnVYM3BvRVRjZlJuWmZwdENydEZ0V0src04vRlpEVnVKVExMUTRnYXlOQm1RSExWMXJzbU12ZHVhbGpiN1gxaXZCcHM9",
            "nombreR"=> "Antonio",
            "apellidoR"=> "Aguirre",
            "telefonoR"=> "3311223344",
            "empresaR"=> "Tu Empresa",
            "nombreD"=> "Freddy",
            "apellidoD"=> "Ramirez",
            "telefonoD"=> "3344332211",
            "empresaD"=> "",
            "recoleccion"=> false,
            "fechaRecoleccion"=> "",
        );*/

        $fields = array(
            "codigoServicio"=> $request->input('codigoServicio'),
            "nombreR"=> $request->input('nombreR'),
            "apellidoR"=> $request->input('apellidoR'),
            "telefonoR"=> $request->input('telefonoR'),
            "empresaR"=> $request->input('empresaR'),
            "nombreD"=> $request->input('nombreD'),
            "apellidoD"=> $request->input('apellidoD'),
            "telefonoD"=> $request->input('telefonoD'),
            "empresaD"=> "",
            "recoleccion"=> false,
            "fechaRecoleccion"=> "",
        );
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          //CURLOPT_URL => $this->API_Endpoint.'/GuiaNacional_sandbox',
          CURLOPT_URL => $this->API_Endpoint.'/GuiaNacional',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario,
            'Clave: '.$this->Clave
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return response()->json([
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ], 409);
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return response()->json([
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return response()->json([
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else{
                return response()->json([
                    'envioexpress'=>$envioexpress_obj
                ], 200);
            }

        }
    }

    public function estadoGuia(Request $request)
    {

        /*$fields = array(
            "Guia"=> "794649276651",
        );*/

        $fields = array(
            //"Guia"=> $request->input('Guia'),
            "guia"=> $request->input('Guia'),
        );
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->API_Endpoint.'/Rastreo',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario,
            'Clave: '.$this->Clave
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return response()->json([
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ], 409);
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return response()->json([
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return response()->json([
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else{
                return response()->json([
                    'envioexpress'=>$envioexpress_obj
                ], 200);
            }

        }
    }

    public function cancelacionGuia(Request $request)
    {

        /*$fields = array(
            "Guia"=> "794649276651",
        );*/

        $fields = array(
            //"Guia"=> $request->input('Guia'),
            "guia"=> $request->input('Guia'),
        );
            
        $fields = json_encode($fields);

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->API_Endpoint.'/Cancelar',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario,
            'Clave: '.$this->Clave
          ),
          CURLOPT_POSTFIELDS => $fields,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        if (!$envioexpress_obj) {
            return response()->json([
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ], 409);
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {

                if ($envioexpress_obj->Mensaje == 'En Proceso de Cancelacion' ||
                    $envioexpress_obj->Mensaje == 'Cancelada') {
                    return response()->json([
                        'envioexpress'=>[
                            'Resultado'=>[
                                'Estado' => 'En proceso de cancelación',
                                'Consulta' => true,
                            ]
                        ],
                        'API'=>'Goopy'
                    ], 200);
                }else{
                    return response()->json([
                        'error'=>$envioexpress_obj->Mensaje,
                        'envioexpress'=>$envioexpress_obj
                    ], 409);    
                }
                
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {

                if ($envioexpress_obj->mensaje == 'En Proceso de Cancelacion' || 
                    $envioexpress_obj->mensaje == 'Cancelada') {
                    return response()->json([
                        'envioexpress'=>[
                            'Resultado'=>[
                                'Estado' => 'En proceso de cancelación',
                                'Consulta' => true,
                            ]
                        ],
                        'API'=>'Goopy'
                    ], 200);
                }else{
                    return response()->json([
                        'error'=>$envioexpress_obj->mensaje,
                        'envioexpress'=>$envioexpress_obj
                    ], 409);    
                }

            }
            else{
                return response()->json([
                    'envioexpress'=>$envioexpress_obj,
                    'API'=>'envioexpress'
                ], 200);
            }

        }
    }

    public function monedero()
    {

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $this->API_Endpoint.'/Monedero',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'GET',
          CURLOPT_HTTPHEADER => array(
            'Usuario: '.$this->Usuario.'s',
            'Clave: '.$this->Clave
          ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        //echo $response;

        $envioexpress_obj = json_decode($response);

        /*if (property_exists($envioexpress_obj, 'Error')) {
            return response()->json([
                'error'=>$envioexpress_obj->Mensaje,
                'envioexpress'=>$envioexpress_obj
            ], 409);
        }else{
            return response()->json([
                'envioexpress'=>$envioexpress_obj
            ], 200);
        }*/

        if (!$envioexpress_obj) {
            return response()->json([
                'error'=>'Error al conectar con EnviosExpress',
                'envioexpress'=>$response
            ], 409);
        }else{

            if (property_exists($envioexpress_obj, 'Error') && $envioexpress_obj->Error) {
                return response()->json([
                    'error'=>$envioexpress_obj->Mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else if (property_exists($envioexpress_obj, 'error') && $envioexpress_obj->error) {
                return response()->json([
                    'error'=>$envioexpress_obj->mensaje,
                    'envioexpress'=>$envioexpress_obj
                ], 409);
            }
            else{
                return response()->json([
                    'envioexpress'=>$envioexpress_obj
                ], 200);
            }

        }
    }

}
