<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiTeikerTrait
{
    //produccion
    private static $base_url_TK = "https://envios.teiker.mx";
    private static $path_TK = "/api";
    private static $user_TK = "9912124361";
    private static $password_TK = "w4Pv1XUDlr5O326Mjh";
    //pruebas
    // private static $base_url_TK = "https://dev.tecc.app";
    // private static $path_TK = "/teiker_v2/public/api";
    // private static $user_TK = "7669273470";
    // private static $password_TK = "pmyuqsFOjkNdHex61D";


    public static function _getApiTeiker()
    {
        //Produccion
        return [
            'base_url_TK'=>static::$base_url_TK,
            'path_TK'=>static::$path_TK,
        ];
        
    }

    public static function _quitarAcentosTK($cadena) {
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

    public static function _cotizarTK(
        $CPOrigen, $CPDestino, $TipoPaquete,
        $Contenido, $Largo, $Alto, $Ancho,
        $Peso
    )
    {
       
        //Armando la peticion cURL
        /*$fields = array(
            "User" => static::$user_TK,
            "Password" => static::$password_TK,
            "CPOrigen" => "64000",
            "PaisOrigen" => "MX",
            "CPDestino" => "44100",
            "PaisDestino" => "MX",
            "Paquetes" => array(
                array(
                    "TipoPaquete" => "1",
                    "Contenido" => "Contenido",
                    "InfoAdicional" => "",
                    "Dimensiones" => array(
                        "Unidad" => "CM",
                        "Largo" => "15",
                        "Alto" => "15",
                        "Ancho" => "15"
                    ),
                    "Peso" => array(
                        "Unidad" => "KG",
                        "Peso" => "1"
                    )
                )
            )
        );*/

        $tipo = "1";

        if($TipoPaquete == 'Caja'){
            $tipo = "1";
        }else if($TipoPaquete == 'Sobre'){
            $tipo = "2";
        }else if($TipoPaquete == 'Tarima'){
            $tipo = "3";
        }

        $fields = array(
            "User" => static::$user_TK,
            "Password" => static::$password_TK,
            "CPOrigen" => $CPOrigen,
            "PaisOrigen" => "MX",
            "CPDestino" => $CPDestino,
            "PaisDestino" => "MX",
            "Paquetes" => array(
                array(
                    "TipoPaquete" => $tipo,
                    "Contenido" => self::_quitarAcentosTK($Contenido),
                    "InfoAdicional" => "",
                    "Dimensiones" => array(
                        "Unidad" => "CM",
                        "Largo" => $Largo,
                        "Alto" => $Alto,
                        "Ancho" => $Ancho
                    ),
                    "Peso" => array(
                        "Unidad" => "KG",
                        "Peso" => $Peso
                    )
                )
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_TK.static::$path_TK."/CotizarEnvio");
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
            return [
                'status'=>409,
                'error'=>'Error al conectar con Teiker',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (property_exists($api_obj, 'Status') && $api_obj->Status == false) {

                    return [
                        'status'=>409,
                        'error'=>$api_obj->Mensaje,
                        'teiker'=>$api_obj
                    ];

                    

                }else if (property_exists($api_obj, 'Status')) {

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'teiker'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>200,
                        'teiker'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'teiker'=>$response
                ];
            }
                  
          
        }
    }

    public static function _ordenarTK(
        $TipoTarifa,

        $O_Nombre,
        $O_Empresa,
        $O_Telefono,
        $O_Estado,
        $O_Ciudad,
        $O_Colonia,
        $O_CodigoPostal,
        $O_Calle,
        $O_NumeroInt,
        $O_NumeroExt,
        $O_Referencia,

        $D_Nombre,
        $D_Empresa,
        $D_Telefono,
        $D_Estado,
        $D_Ciudad,
        $D_Colonia,
        $D_CodigoPostal,
        $D_Calle,
        $D_NumeroInt,
        $D_NumeroExt,
        $D_Referencia,

        $TipoPaquete,
        $Contenido, 
        $Largo, 
        $Alto, 
        $Ancho,
        $Peso,
        $Recoleccion
    )
    {
       
        //Armando la peticion cURL
        
        $tipo = 1;

        if($TipoPaquete == 'Caja'){
            $tipo = 1;
        }else if($TipoPaquete == 'Sobre'){
            $tipo = 2;
        }else if($TipoPaquete == 'Tarima'){
            $tipo = 3;
        }

        $Recoleccion_aux = "No";
        if($Recoleccion == 1){
            $Recoleccion_aux = "Si";
        }

        $fields = array(
            "User" => static::$user_TK,
            "Password" => static::$password_TK,

            "Tarifa" => array(
                "TipoTarifa" => $TipoTarifa,
                "Recoleccion" => $Recoleccion_aux,
                "PagoContraEntrega" => 0,
                "ReferenciaEnvio" => 123456789
            ),

            "Origen" => array(
                "Nombre" => self::_quitarAcentosTK($O_Nombre),
                "Empresa" => self::_quitarAcentosTK($O_Empresa),
                "Telefono" => $O_Telefono,
                "Email" => "hola@bennuu.mx",
                "EnviarCorreo" => "No",
                "Domicilio" => array(
                    "Pais" => "MX",
                    "Estado" => self::_quitarAcentosTK($O_Estado),
                    "Ciudad" => self::_quitarAcentosTK($O_Ciudad),
                    "Colonia" => self::_quitarAcentosTK($O_Colonia),
                    "CodigoPostal" => $O_CodigoPostal,
                    "Calle" => self::_quitarAcentosTK($O_Calle),
                    "NumeroInt" => $O_NumeroInt,
                    "NumeroExt" => $O_NumeroExt,
                ),
                "Referencia" => self::_quitarAcentosTK($O_Referencia)
            ),

            "Destino" => array(
                "Nombre" => self::_quitarAcentosTK($D_Nombre),
                "Empresa" => self::_quitarAcentosTK($D_Empresa),
                "Telefono" => self::_quitarAcentosTK($D_Telefono),
                "Email" => "hola@bennuu.mx",
                "EnviarCorreo" => "No",
                "Domicilio" => array(
                    "Pais" => "MX",
                    "Estado" => self::_quitarAcentosTK($D_Estado),
                    "Ciudad" => self::_quitarAcentosTK($D_Ciudad),
                    "Colonia" => self::_quitarAcentosTK($D_Colonia),
                    "CodigoPostal" => $D_CodigoPostal,
                    "Calle" => self::_quitarAcentosTK($D_Calle),
                    "NumeroInt" => $D_NumeroInt,
                    "NumeroExt" => $D_NumeroExt,
                ),
                "Referencia" => self::_quitarAcentosTK($D_Referencia)
            ),

            "Paquetes" => array(
                array(
                    "TipoPaquete" => $tipo,
                    "Contenido" => self::_quitarAcentosTK($Contenido),
                    "InfoAdicional" => "",
                    "Dimensiones" => array(
                        "Unidad" => "CM",
                        "Largo" => $Largo,
                        "Alto" => $Alto,
                        "Ancho" => $Ancho
                    ),
                    "Peso" => array(
                        "Unidad" => "KG",
                        "Peso" => $Peso
                    )
                )
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_TK.static::$path_TK."/CrearEnvio");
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
            return [
                'status'=>409,
                'error'=>'Error al conectar con Teiker',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (property_exists($api_obj, 'Status') && $api_obj->Status == false) {

                    return [
                        'status'=>409,
                        'error'=>$api_obj->Mensaje,
                        'teiker'=>$api_obj
                    ];  

                }else if (property_exists($api_obj, 'Status') && $api_obj->Status == "Ok") {

                    return [
                        'status'=>200,
                        'teiker'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'teiker'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'teiker'=>$response
                ];
            }
                  
          
        }
    }

    public static function _rastrearTK(
        $GuiaCodigo
    )
    {
       
        //Armando la peticion cURL
        $fields = array(
            "User" => static::$user_TK,
            "Password" => static::$password_TK,
            "GuiaCodigo" => $GuiaCodigo
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_TK.static::$path_TK."/RastrearEnvio");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        // curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con Teiker',
                'teiker'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {

                if (is_object($api_obj) && property_exists($api_obj, $GuiaCodigo)) {

                    $guia = $api_obj->$GuiaCodigo;
        
                    // Acceder a las propiedades del objeto
                    if (property_exists($guia, "Status") && property_exists($guia, "TrackingData")) {
                        return [
                            'status'=>200,
                            'flag_rastreo'=>true,
                            'message'=>'',
                            'teiker'=>$api_obj
                        ];
                    } else {

                        return [
                            'status'=>409,
                            'error'=>"Las propiedades 'Status' o 'TrackingData' no existen.",
                            'teiker'=>$api_obj
                        ];
                    }

                    
                }
                // Verificar si la respuesta es del tipo 1 (array con un elemento que contiene "GUÍA NO EXISTE")
                else if (is_array($api_obj) && isset($api_obj[0]) && is_object($api_obj[0])) {
                    $keys = array_keys(get_object_vars($api_obj[0]));
                    $GuiaCodigo = $keys[0];
                    $status = $api_obj[0]->$GuiaCodigo;

                    return [
                        'status'=>409,
                        'error'=>$status,
                        'teiker'=>$api_obj
                    ];
                } 
                else {
                    //echo "Respuesta no reconocida";

                    return [
                        'status'=>200,
                        'flag_rastreo'=>false,
                        'message'=>'Rastreo no disponible',
                        'teiker'=>$api_obj
                    ];
                }

                
            }else{
                return [
                    'status'=>200,
                    'flag_rastreo'=>false,
                    'message'=>'Rastreo no disponible.',
                    'teiker'=>$response
                ];
            }
                  
          
        }
    }

    public static function _getResponseOrdenarTK(
        $TipoTarifa,

        $O_Nombre,
        $O_Empresa,
        $O_Telefono,
        $O_Estado,
        $O_Ciudad,
        $O_Colonia,
        $O_CodigoPostal,
        $O_Calle,
        $O_NumeroInt,
        $O_NumeroExt,
        $O_Referencia,

        $D_Nombre,
        $D_Empresa,
        $D_Telefono,
        $D_Estado,
        $D_Ciudad,
        $D_Colonia,
        $D_CodigoPostal,
        $D_Calle,
        $D_NumeroInt,
        $D_NumeroExt,
        $D_Referencia,

        $TipoPaquete,
        $Contenido, 
        $Largo, 
        $Alto, 
        $Ancho,
        $Peso,
        $Recoleccion
    )
    {
       
        //Armando la peticion cURL
        
        $tipo = 1;

        if($TipoPaquete == 'Caja'){
            $tipo = 1;
        }else if($TipoPaquete == 'Sobre'){
            $tipo = 2;
        }else if($TipoPaquete == 'Tarima'){
            $tipo = 3;
        }

        $Recoleccion_aux = "No";
        if($Recoleccion == 1){
            $Recoleccion_aux = "Si";
        }

        $fields = array(
            "User" => static::$user_TK,
            "Password" => static::$password_TK,

            "Tarifa" => array(
                "TipoTarifa" => $TipoTarifa,
                "Recoleccion" => $Recoleccion_aux,
                "PagoContraEntrega" => 0,
                "ReferenciaEnvio" => 123456789
            ),

            "Origen" => array(
                "Nombre" => self::_quitarAcentosTK($O_Nombre),
                "Empresa" => self::_quitarAcentosTK($O_Empresa),
                "Telefono" => $O_Telefono,
                "Email" => "hola@bennuu.mx",
                "EnviarCorreo" => "No",
                "Domicilio" => array(
                    "Pais" => "MX",
                    "Estado" => self::_quitarAcentosTK($O_Estado),
                    "Ciudad" => self::_quitarAcentosTK($O_Ciudad),
                    "Colonia" => self::_quitarAcentosTK($O_Colonia),
                    "CodigoPostal" => $O_CodigoPostal,
                    "Calle" => self::_quitarAcentosTK($O_Calle),
                    "NumeroInt" => $O_NumeroInt,
                    "NumeroExt" => $O_NumeroExt,
                ),
                "Referencia" => self::_quitarAcentosTK($O_Referencia)
            ),

            "Destino" => array(
                "Nombre" => self::_quitarAcentosTK($D_Nombre),
                "Empresa" => self::_quitarAcentosTK($D_Empresa),
                "Telefono" => self::_quitarAcentosTK($D_Telefono),
                "Email" => "hola@bennuu.mx",
                "EnviarCorreo" => "No",
                "Domicilio" => array(
                    "Pais" => "MX",
                    "Estado" => self::_quitarAcentosTK($D_Estado),
                    "Ciudad" => self::_quitarAcentosTK($D_Ciudad),
                    "Colonia" => self::_quitarAcentosTK($D_Colonia),
                    "CodigoPostal" => $D_CodigoPostal,
                    "Calle" => self::_quitarAcentosTK($D_Calle),
                    "NumeroInt" => $D_NumeroInt,
                    "NumeroExt" => $D_NumeroExt,
                ),
                "Referencia" => self::_quitarAcentosTK($D_Referencia)
            ),

            "Paquetes" => array(
                array(
                    "TipoPaquete" => $tipo,
                    "Contenido" => self::_quitarAcentosTK($Contenido),
                    "InfoAdicional" => "",
                    "Dimensiones" => array(
                        "Unidad" => "CM",
                        "Largo" => $Largo,
                        "Alto" => $Alto,
                        "Ancho" => $Ancho
                    ),
                    "Peso" => array(
                        "Unidad" => "KG",
                        "Peso" => $Peso
                    )
                )
            )
        );
    
        $fields = json_encode($fields);

        return $fields;
        
    }

   
    

}
