<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ApiCargoMartTrait
{
    //produccion
    private static $base_url_CM = "https://pe-api.cargomart.com.mx";
    private static $path_CM = "/api/v1";
    private static $cliente_token_CM = "97a89936707a6e45";
    private static $username_CM = "878aa2";
    private static $password_CM = "077cdaab1c";
    //pruebas
    // private static $base_url_CM = "https://dev-pe-api.cargomart.com.mx";
    // private static $path_CM = "/api/v1";
    // private static $cliente_token_CM = "93426ad07676c939";
    // private static $username_CM = "3ff51f";
    // private static $password_CM = "508045acbad91e";

    public static function _quitarAcentosCM($cadena) {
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
    

    public static function _cotizarCM(
        $O_zipCode,
        $O_colonyName,
        $O_state,

        $D_zipCode,
        $D_colonyName,
        $D_state,

        $TipoPaquete,
        $weight,
        $longShip,
        $widthShip,
        $highShip
    )
    {
       
        //Armando la peticion cURL
       
        /*$fields = array(
            "header" => array(
                "cliente_token" => static::$cliente_token_CM,
                "username" => static::$username_CM,
                "password" => static::$password_CM
            ),
            "body" => array(
                "request" => array(
                    "data" => array(
                        "clientAddrOrig" => array(
                            "zipCode" => "91919",
                            "colonyName" => "Reforma",
                            "country" => "MÉXICO",
                            "state" => "Veracruz de Ignacio de la Llave"
                        ),
                        "clientAddrDest" => array(
                            "zipCode" => "64340",
                            "colonyName" => "Cumbres Elite Sector Villas",
                            "country" => "MÉXICO",
                            "state" => "Nuevo León"
                        ),
                        "services" => array(
                            "dlvyType" => "1",
                            "ackType" => "N",
                            "totlDeclVlue" => 0,
                            "invType" => "N",
                            "radType" => "1"
                        ),
                        "otherServices" => array(
                            "otherServices" => array()
                        ),
                        "shipmentDetail" => array(
                            "shipments" => array(
                                array(
                                    "sequence" => 1,
                                    "quantity" => 1,
                                    "shpCode" => "2",
                                    "weight" => 30,
                                    "longShip" => 11,
                                    "widthShip" => 11,
                                    "highShip" => 11
                                )
                            )
                        ),
                        "quoteServices" => array(
                            "ALL"
                        )
                    ),
                    "objectDTO" => null
                ),
                "response" => null
            )
        );*/

        $shpCode = "2";

        if($TipoPaquete == 'Sobre'){
            $shpCode = "1";
        }else if($TipoPaquete == 'Caja'){
            $shpCode = "2";
        }else if($TipoPaquete == 'Tarima'){
            $shpCode = "11";
        }

        $fields = array(
            "header" => array(
                "cliente_token" => static::$cliente_token_CM,
                "username" => static::$username_CM,
                "password" => static::$password_CM
            ),
            "body" => array(
                "request" => array(
                    "data" => array(
                        "clientAddrOrig" => array(
                            "zipCode" => $O_zipCode,
                            "colonyName" => self::_quitarAcentosCM($O_colonyName),
                            "country" => "MÉXICO",
                            "state" => $O_state
                        ),
                        "clientAddrDest" => array(
                            "zipCode" => $D_zipCode,
                            "colonyName" => self::_quitarAcentosCM($D_colonyName),
                            "country" => "MÉXICO",
                            "state" => $D_state
                        ),
                        "services" => array(
                            "dlvyType" => "1",
                            "ackType" => "N",
                            "totlDeclVlue" => 0,
                            "invType" => "N",
                            "radType" => "1"
                        ),
                        "otherServices" => array(
                            "otherServices" => array()
                        ),
                        "shipmentDetail" => array(
                            "shipments" => array(
                                array(
                                    "sequence" => 1,
                                    "quantity" => 1,
                                    "shpCode" => $shpCode,
                                    "weight" => $weight,
                                    "longShip" => $longShip,
                                    "widthShip" => $widthShip,
                                    "highShip" => $highShip
                                )
                            )
                        ),
                        "quoteServices" => array(
                            //"ALL"
                            "ST"
                        )
                    ),
                    "objectDTO" => null
                ),
                "response" => null
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_CM.static::$path_CM."/cotizador");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Accept: application/json",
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
                'error'=>'Error al conectar con CargoMart',
                'cargomart'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == false
                ) {

                    return [
                        'status'=>409,
                        'error'=>'Error al cotizar',
                        'cargomart'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == true &&
                    property_exists($api_obj->body->response, 'data') &&
                    $api_obj->body->response->data
                ) {

                    return [
                        'status'=>200,
                        'cargomart'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'cargomart'=>$api_obj
                    ];

                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'cargomart'=>$response
                ];
            }
                  
          
        }
    }

    public static function _ordenarCM(
        $typeSrvcId,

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
        $productIDSAT,
        $valor_mercancia
    )
    {
       
        //Armando la peticion cURL
       
        /*$fields = array(
            "header" => array(
                "cliente_token" => "93426ad07676c939",
                "username" => "3ff51f",
                "password" => "508045acbad91e"
            ),
            "body" => array(
                "request" => array(
                    "data" => array(
                        array(
                            "billRad" => "REQUEST",
                            "billClntId" => "24484819",
                            "pymtMode" => "PAID",
                            "pymtType" => "C",
                            "comt" => "check insurance amount",
                            "radGuiaAddrDTOList" => array(
                                array(
                                    "addrLin1" => "MÉXICO",
                                    "addrLin3" => "México",
                                    "addrLin4" => "Ecatepec de Morelos",
                                    "addrLin5" => "Ecatepec de Morelos",
                                    "addrLin6" => "Urbana Ixhuatepec",
                                    "strtName" => "zona plus origin",
                                    "alias" => "origin alias",
                                    "drnr" => "99",
                                    "phno1" => "7867867677",
                                    "zipCode" => "55349",
                                    "clntName" => "origin zona plus check",
                                    "email" => "o1@mailinator.com",
                                    "contacto" => "name",
                                    "addrType" => "ORIGIN"
                                ),
                                array(
                                    "addrLin1" => "MÉXICO",
                                    "addrLin3" => "Oaxaca",
                                    "addrLin4" => "San Juan Bautista Tuxtepec",
                                    "addrLin5" => "San Juan Bautista Tuxtepec",
                                    "addrLin6" => "INFONAVIT El Nanche",
                                    "strtName" => "destination  zona plus",
                                    "alias" => "destination alias",
                                    "drnr" => "88",
                                    "phno1" => "7676756675",
                                    "zipCode" => "68360",
                                    "clntName" => "destination zona plus check",
                                    "email" => "dn@mailinator.com",
                                    "contacto" => "name",
                                    "addrType" => "DESTINATION"
                                )
                            ),
                            "radSrvcItemDTOList" => array(
                                array(
                                    "srvcId" => "PAQUETE",
                                    "weight" => "60",
                                    "volL" => "60",
                                    "volW" => "60",
                                    "volH" => "60",
                                    "cont" => "Tester de brecha de bujías Indicador de espacio entre bujías",
                                    "productIDSAT" => "25191813",
                                    "qunt" => "1"
                                )
                            ),
                            "listSrvcItemDTO" => array(
                                array(
                                    "srvcId" => "EAD",
                                    "value1" => ""
                                ),
                                array(
                                    "srvcId" => "RAD",
                                    "value1" => ""
                                ),
                                array(
                                    "srvcId" => "INV",
                                    "value1" => "1500.00"
                                )
                            ),
                            "typeSrvcId" => "STD-T",
                            "listRefs" => array(
                                array(
                                    "grGuiaRefr" => "670|test"
                                )
                            )
                        )
                    ),
                    "objectDTO" => null
                ),
                "response" => null
            )
        );*/

        $paquete_type = "PACKETS";
        $valor_seguro = "";

        if($TipoPaquete == 'Sobre'){
            $paquete_type = "ENVELOP";
        }else if($TipoPaquete == 'Caja'){
            //$paquete_type = "PAQUETE";
            $paquete_type = "PACKETS";
        }else if($TipoPaquete == 'Tarima'){
            $paquete_type = "TARIMA";
        }

        $fields = array(
            "header" => array(
                "cliente_token" => static::$cliente_token_CM,
                "username" => static::$username_CM,
                "password" => static::$password_CM
            ),
            "body" => array(
                "request" => array(
                    "data" => array(
                        array(
                            "billRad" => "REQUEST",
                            "billClntId" => "24484819",
                            "pymtMode" => "PAID",
                            "pymtType" => "C",
                            "comt" => "IPN",
                            "radGuiaAddrDTOList" => array(
                                array(
                                    "addrLin1" => "MÉXICO",
                                    "addrLin3" => self::_quitarAcentosCM($O_Estado),
                                    "addrLin4" => self::_quitarAcentosCM($O_Ciudad),
                                    "addrLin5" => self::_quitarAcentosCM($O_Ciudad),
                                    "addrLin6" => self::_quitarAcentosCM($O_Colonia),
                                    "strtName" => self::_quitarAcentosCM($O_Calle),
                                    "alias" => "origin alias",
                                    "drnr" => $O_NumeroExt,
                                    "phno1" => $O_Telefono,
                                    "zipCode" => $O_CodigoPostal,
                                    "clntName" => self::_quitarAcentosCM($O_Nombre),
                                    "email" => "hola@bennuu.mx",
                                    "contacto" => "name",
                                    "addrType" => "ORIGIN"
                                ),
                                array(
                                    "addrLin1" => "MÉXICO",
                                    "addrLin3" => self::_quitarAcentosCM($D_Estado),
                                    "addrLin4" => self::_quitarAcentosCM($D_Ciudad),
                                    "addrLin5" => self::_quitarAcentosCM($D_Ciudad),
                                    "addrLin6" => self::_quitarAcentosCM($D_Colonia),
                                    "strtName" => self::_quitarAcentosCM($D_Calle),
                                    "alias" => "destination alias",
                                    "drnr" => $D_NumeroExt,
                                    "phno1" => $D_Telefono,
                                    "zipCode" => $D_CodigoPostal,
                                    "clntName" => self::_quitarAcentosCM($D_Nombre),
                                    "email" => "hola@bennuu.mx",
                                    "contacto" => "name",
                                    "addrType" => "DESTINATION"
                                )
                            ),
                            "radSrvcItemDTOList" => array(
                                array(
                                    "srvcId" => $paquete_type,
                                    "weight" => strval($Peso),
                                    "volL" => strval($Largo),
                                    "volW" => strval($Ancho),
                                    "volH" => strval($Alto),
                                    "cont" => self::_quitarAcentosCM($Contenido),
                                    "productIDSAT" => $productIDSAT,
                                    "qunt" => "1"
                                )
                            ),
                            "listSrvcItemDTO" => array(
                                array(
                                    "srvcId" => "EAD",
                                    "value1" => ""
                                ),
                                array(
                                    "srvcId" => "RAD",
                                    "value1" => ""
                                )/*,
                                array(
                                    "srvcId" => "INV",
                                    "value1" => strval($valor_mercancia)
                                )*/
                            ),
                            "typeSrvcId" => $typeSrvcId,
                            "listRefs" => array(
                                array(
                                    "grGuiaRefr" => "Bennuu"
                                )
                            )
                        )
                    ),
                    "objectDTO" => null
                ),
                "response" => null
            )
        );

        // if ($TipoPaquete == 'Caja' || $TipoPaquete == 'Tarima') {
        //     // [] agregar al final del array
        //     $fields['body']['request']['data'][0]['listSrvcItemDTO'][] = array(
        //         "srvcId" => "INV",
        //         "value1" => strval($valor_mercancia)
        //     );
        // }

        //file_put_contents('log_guias.txt', print_r($fields, true), FILE_APPEND);
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_CM.static::$path_CM."/envioCreado");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Accept: application/json",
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
                'error'=>'Error al conectar con CargoMart',
                'cargomart'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == false
                ) {

                    return [
                        'status'=>409,
                        'error'=>'Error al generar la guía',
                        'cargomart'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == true &&
                    property_exists($api_obj->body->response, 'data') &&
                    $api_obj->body->response->data
                ) {

                    return [
                        'status'=>200,
                        'cargomart'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'cargomart'=>$api_obj
                    ];

                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'cargomart'=>$response
                ];
            }
                  
          
        }
    }

    public static function _imprimirCM(
        $trackingNoGen
    )
    {
        
        //Armando la peticion cURL
        
        // $fields = array();
    
        // $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_CM.static::$path_CM."/impression?trackingNoGen=".$trackingNoGen."&measure=4x6");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Accept: application/json",
            "Content-Type: application/json"
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        //curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al conectar con CargoMart',
                'cargomart'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            return [
                'status'=>200,
                'cargomart'=>$response
            ];
                    
            
        }
    }

    public static function _cancelarCM(
        $trackingNoGen
    )
    {
       
        //Armando la peticion cURL

        $fields = array(
            "header" => array(
                "cliente_token" => static::$cliente_token_CM,
                "username" => static::$username_CM,
                "password" => static::$password_CM
            ),
            "body" => array(
                "request" => array(
                    "data" => array(
                        $trackingNoGen
                    )
                )
            )
        );
    
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, static::$base_url_CM.static::$path_CM."/envioCancelar");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Accept: application/json",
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
                'error'=>'Error al conectar con CargoMart',
                'cargomart'=>$err
            ];
        } else {
            //echo $response;

            //var_dump($response);

            //print($response); 
            //dd($response);

            $api_obj = json_decode($response);

            if ($api_obj) {
                if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == false
                ) {

                    return [
                        'status'=>409,
                        'error'=>'Error al cancelar',
                        'cargomart'=>$api_obj
                    ];

                }else if (
                    property_exists($api_obj, 'body') && 
                    property_exists($api_obj->body, 'response') &&
                    property_exists($api_obj->body->response, 'success') &&
                    $api_obj->body->response->success == true &&
                    property_exists($api_obj->body->response, 'data') &&
                    $api_obj->body->response->data
                ) {

                    return [
                        'status'=>200,
                        'cargomart'=>$api_obj
                    ];

                }else{

                    return [
                        'status'=>409,
                        'error'=>'Error en formato de la respuesta',
                        'cargomart'=>$api_obj
                    ];

                }

                
            }else{
                return [
                    'status'=>409,
                    'error'=>'Sin respuesta',
                    'cargomart'=>$response
                ];
            }
                  
          
        }
    }

    public static function _rastrearCM(
        $trackingNoGen
    )
    {
        
        //Armando la peticion cURL
        
        // $fields = array();
    
        // $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://cc.paquetexpress.com.mx/ptxws/rest/api/v1/guia/historico/".$trackingNoGen."/@1@2@3@4@5?source=WEBPAGE");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        //curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        if ($err) {
            //echo "cURL Error #:" . $err;
            return [
                'status'=>409,
                'error'=>'Error al rastrear',
                'cargomart'=>$err
            ];
        } else {

            return [
                'status'=>200,
                'cargomart'=>$response
            ];
                    
            
        }
    }


   
    

}
