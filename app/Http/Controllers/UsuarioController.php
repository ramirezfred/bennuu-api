<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
//use Illuminate\Support\Facades\DB;
use Hash;
use DB;

use Mail;
use Session;
use Redirect;
use Swift_SmtpTransport;
use Swift_Mailer;

use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Exception;
use DateTime;
use Validator;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\SmsTrait;
use App\Http\Traits\BlackListTrait;

date_default_timezone_set('America/Mexico_City');

class UsuarioController extends Controller
{
    use UtilitiesTrait;
    use SmsTrait;
    use BlackListTrait;
    
    public function store(Request $request)
    {
        // Primero comprobaremos si estamos recibiendo todos los campos.
        if ( !$request->input('email') || !$request->input('password'))
        {
            // Se devuelve un array error con los errors encontrados y cabecera HTTP 422 Unprocessable Entity – [Entidad improcesable] Utilizada para messagees de validación.
            return response()->json(['error'=>'Faltan datos necesarios para el proceso de alta.'],422);
        } 
        
        $aux = \App\User::where('email', $request->input('email'))->get();
        if(count($aux)!=0){
            //Devolvemos un código 409 Conflict. 
            return response()->json(['error'=>'Ya existe un usuario con el email '.$request->input('email')], 409);
        }

        // $auxCli = \App\User::where('telefono', $request->input('telefono'))->get();
        // if (count($auxCli)!=0) {
        //     return response()->json(['error'=>'Ya existe otro usauario con el teléfono '.$request->input('telefono')], 409);
        // }

        /*Primero creo una instancia en la tabla usuarios*/
        $usuario = new \App\User;
        $usuario->email = $request->input('email');
        $usuario->password = Hash::make($request->input('password'));

        // $password = null;
        // //Generamos el codigo aleatorio

        // // Para cuando deseas que la cadena este compuesta por letras y numeros
        // $salt = '1234567890';

        // $rand = '';
        // $i = 0;
        // $length = 6;

        // while ($i < $length) {
        //     //Loop hasta que el string aleatorio contenga la longitud ingresada.
        //     $num = rand() % strlen($salt);
        //     $tmp = substr($salt, $num, 1);
        //     $rand = $rand . $tmp;
        //     $i++;
        // }

        // $password = $rand;
        
        // $usuario->password = Hash::make($password);
        //$usuario->password = Hash::make('adminguiasinternow2022');
        $usuario->nombre = $request->input('nombre');
        $usuario->telefono = '5555555555';
        //$usuario->imagen = $request->input('imagen');
        $usuario->tipo_usuario = 2;
        //$usuario->codigo_verificacion = $request->input('codigo_verificacion');
        //$usuario->validado = $request->input('validado');
        $usuario->status = 0;
        $usuario->saldo = 0;
        //$usuario->codigo_ususario = $request->input('codigo_ususario');
        //$usuario->count_sms = $request->input('count_sms');
        //$usuario->curp = $request->input('curp');
        //$usuario->eliminado = $eliminado;
        $usuario->comision = 7;
        $usuario->comision2 = 7;
        $usuario->tipo_comision = 'adicional';
        $usuario->tipo_comision2 = 'adicional';

        if($usuario->save()){

            //$this->_smsMasivos($password, $request->input('telefono'));

            //para los documentos
            $newArchivo=\App\Archivo::create([
                
                'usuario_id' => $usuario->id,
                'ine' => null,
                'csf' => null,
                'cd' => null,
                'contrato' => null,

            ]); 

            try {
                $this->emailAdminNewUser($usuario->id,'ventas@bennuu.mx'); 
            } catch (Exception $e) {
                
            }

            try {
                $this->emailUserBienvenida($usuario->id); 
            } catch (Exception $e) {
                
            }

            try {
                $this->emailAdminNewUser($usuario->id,'tonii.jaam@gmail.com'); 
            } catch (Exception $e) {
                
            }

           return response()->json(['message'=>'Usuario creado con éxito.', 'usuario'=>$usuario], 200);
        }else{
            return response()->json(['error'=>'Error al crear el usuario.'], 500);
        }
    }

    public function storeSubUser(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $padre = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        if ( !$request->input('email') || !$request->input('password'))
        {
            // Se devuelve un array error con los errors encontrados y cabecera HTTP 422 Unprocessable Entity – [Entidad improcesable] Utilizada para messagees de validación.
            return response()->json(['error'=>'Faltan datos necesarios para el proceso de alta.'],422);
        } 
        
        $aux = \App\User::where('email', $request->input('email'))->get();
        if(count($aux)!=0){
            //Devolvemos un código 409 Conflict. 
            return response()->json(['error'=>'Ya existe un usuario con el email '.$request->input('email')], 409);
        }

        // $auxCli = \App\User::where('telefono', $request->input('telefono'))->get();
        // if (count($auxCli)!=0) {
        //     return response()->json(['error'=>'Ya existe otro usauario con el teléfono '.$request->input('telefono')], 409);
        // }

        if($padre->padre_id){
            //Devolvemos un código 409 Conflict. 
            return response()->json(['error'=>'Solo los administradores pueden crear Subusuarios'], 409);
        }

        /*Primero creo una instancia en la tabla usuarios*/
        $usuario = new \App\User;
        $usuario->email = $request->input('email');
        $usuario->password = Hash::make($request->input('password'));
        $usuario->nombre = $request->input('nombre');
        $usuario->telefono = '5555555555';
        //$usuario->imagen = $request->input('imagen');
        $usuario->tipo_usuario = 2;
        //$usuario->codigo_verificacion = $request->input('codigo_verificacion');
        //$usuario->validado = $request->input('validado');
        $usuario->status = 1;
        $usuario->saldo = 0;
        //$usuario->codigo_ususario = $request->input('codigo_ususario');
        //$usuario->count_sms = $request->input('count_sms');
        //$usuario->curp = $request->input('curp');
        //$usuario->eliminado = $eliminado;
        $usuario->comision = $padre->comision;
        $usuario->comision2 = $padre->comision2;
        $usuario->tipo_comision = $padre->tipo_comision;
        $usuario->tipo_comision2 = $padre->tipo_comision2;
        $usuario->padre_id = $padre->id;

        if($usuario->save()){

            //para los documentos
            $newArchivo=\App\Archivo::create([
                
                'usuario_id' => $usuario->id,
                'ine' => null,
                'csf' => null,
                'cd' => null,
                'contrato' => null,

            ]); 
            
            try {
                $this->emailAdminNewSubUser($usuario->id,'ventas@bennuu.mx',$padre->email); 
            } catch (Exception $e) {
                
            }

            try {
                $this->emailAdminNewSubUser($usuario->id,'tonii.jaam@gmail.com',$padre->email); 
            } catch (Exception $e) {
                
            }

           return response()->json(['message'=>'Usuario creado con éxito.', 'usuario'=>$usuario], 200);
        }else{
            return response()->json(['error'=>'Error al crear el usuario.'], 500);
        }
    }

    public function getSaldo(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Cargar el saldo de la cuenta padre
        if($usuario->padre_id){
            $usuario_padre=\App\User::find($usuario->padre_id);
            $message = 'Tu saldo es '.$usuario_padre->saldo.' MXN.';
            $saldo = $usuario_padre->saldo;
        }else{
            $message = 'Tu saldo es '.$usuario->saldo.' MXN.';
            $saldo = $usuario->saldo;
        }
        
        return response()->json([
            'message'=>$message,
            'saldo'=>$saldo
        ], 200);

    }

    public function updateFacturacion(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        } 
        
        // Listado de campos recibidos teóricamente.
        $rfc=$request->input('rfc'); 
        $business_name=$request->input('business_name');  
        $regimen=$request->input('regimen');
        $zip_code = $request->input('zip_code');
        $provided_id = $request->input('provided_id');
        $description = $request->input('description');
        $physical=$request->input('physical');
        $moral=$request->input('moral');
        $provided_id_regimen=$request->input('provided_id_regimen');
        $description_regimen=$request->input('description_regimen');
        $business_email=$request->input('business_email');

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if ($rfc != null && $rfc!='')
        {
            $usuario->rfc = $rfc;
            $bandera=true;
        }

        if ($business_name != null && $business_name!='')
        {
            $usuario->business_name = $business_name;
            $bandera=true;
        }

        if ($regimen != null && $regimen!='')
        {
            $usuario->regimen = $regimen;
            $bandera=true;
        }

        if ($zip_code != null && $zip_code!='')
        {
            $usuario->zip_code = $zip_code;
            $bandera=true;
        }

        if ($provided_id != null && $provided_id!='')
        {
            $usuario->provided_id = $provided_id;
            $bandera=true;
        }

        if ($description != null && $description!='')
        {
            $usuario->description = $description;
            $bandera=true;
        }

        if ($provided_id_regimen != null && $provided_id_regimen!='')
        {
            $usuario->provided_id_regimen = $provided_id_regimen;
            $bandera=true;
        }

        if ($description_regimen != null && $description_regimen!='')
        {
            $usuario->description_regimen = $description_regimen;
            $bandera=true;
        }

        if ($business_email != null && $business_email!='')
        {
            $usuario->business_email = $business_email;
            $bandera=true;
        }


        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Datos de facturación actualizados.'], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar los datos.'], 500);
            }        
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún dato.'],500);
        }
    }

    public function updateStatus(Request $request, $usuario_id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($usuario_id);

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado.'], 404);
        }    
        
        // Listado de campos recibidos teóricamente.
        $status=$request->input('status');

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if (($status != null && $status!='') || $status === 0)
        {
            $usuario->status = $status;
            $bandera=true;

            if($status == 1){
                $this->_desbanear($usuario->id);
            }
        }
       
        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Usuario actualizado.',
                 'usuario'=>$usuario], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar el usuario.'], 500);
            }           
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún al usuario.'],500);
        }
    }

    public function updateValidado(Request $request, $usuario_id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($usuario_id);

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado.'], 404);
        }    
        
        // Listado de campos recibidos teóricamente.
        $validado=$request->input('validado');

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if (($validado != null && $validado!='') || $validado === 0)
        {
            $usuario->validado = $validado;
            $bandera=true;

            // if($validado == 1){
            //     $this->_desbanear($usuario->id);
            // }
        }
       
        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Usuario actualizado.',
                 'usuario'=>$usuario], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar el usuario.'], 500);
            }           
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún al usuario.'],500);
        }
    }

    public function getClientes(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $clientes = \App\User::
            select('id','created_at','email','nombre','telefono',
            'tipo_usuario','validado','status','saldo','rfc','comision','comision2','tipo_comision','tipo_comision2','padre_id')
            ->whereNull('flag_eliminado')
            ->where('tipo_usuario', 2)
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($clientes); $i++) { 
            if ($clientes[$i]->validado == null || $clientes[$i]->validado == 0) {
                $clientes[$i]->validado = 'No';
            }
            if ($clientes[$i]->validado == 1) {
                $clientes[$i]->validado = 'Si';
            }
        }

        return response()->json([
            'clientes'=>$clientes,
        ], 200);
    }

    public function getSubusuarios(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $padre = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $clientes = \App\User::
            select('id','created_at','email','nombre','telefono',
            'tipo_usuario','validado','status','saldo','rfc','comision','comision2','tipo_comision','tipo_comision2')
            ->whereNull('flag_eliminado')
            ->where('tipo_usuario', 2)
            ->where('padre_id', $padre->id)
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($clientes); $i++) { 
            if ($clientes[$i]->validado == null || $clientes[$i]->validado == 0) {
                $clientes[$i]->validado = 'No';
            }
            if ($clientes[$i]->validado == 1) {
                $clientes[$i]->validado = 'Si';
            }
        }

        return response()->json([
            'clientes'=>$clientes,
        ], 200);
    }

    public function recargarSaldo(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            'usuario_id'=>'required|integer',
            'saldo'=>'required|numeric',
            'pass_config'=>'required|string'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        if($admin->pass_config != md5($request->input('pass_config'))){
            return response()->json(['error' => 'Password inválido.'], 401);
        }

        $usuario = \App\User::find($request->input('usuario_id'));
        if(count($usuario)==0){
            return response()->json(['error'=>'Usuario no encontrado'], 500);
        }

        //Agregar el saldo al usuario
        $newSaldo = $usuario->saldo + $request->input('saldo');
        $usuario->saldo = $newSaldo;
        $usuario->save();

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 2, //recarga
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $request->input('saldo'),
            'saldo' => $usuario->saldo,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Aprobado',
            'api_tipo_pago' => 'Transferencia',
            'conekta_id' => null,
            'servicio_id' => null,
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]); 

        /*Verificar si el usuario tiene sobrepesos
         para pagarlos automaticamente*/
        $this->verificarSobrepesos($usuario->id);

        $usuario = \App\User::find($request->input('usuario_id'));

        return response()->json([
            'message'=>'Saldo agregado.',
            'saldo'=>$usuario->saldo
        ], 200);
    }

    public function verificarSobrepesos($usuario_id)
    {
        $sobrepesos = \App\Sobrepeso::
            where('estado',0) //pendiente por pagar
            ->where('usuario_id',$usuario_id)
            ->get();

        if(count($sobrepesos)==0){
            return 0;
        }

        $usuario = \App\User::find($usuario_id);

        for ($i=0; $i < count($sobrepesos); $i++) { 

            //verificar si el usuario tiene sado
            // suficiente para generar el pago inmediato
            if ($usuario->saldo >= $sobrepesos[$i]->total) {
                
                //pasar a pagado
                $sobrepesos[$i]->estado = 1;
                $sobrepesos[$i]->save();

                //descontar saldo al usuario
                $saldo = $usuario->saldo - $sobrepesos[$i]->total;
                $usuario->saldo = $saldo;
                $usuario->save();

                //para la facturacion
                $newMovimiento=\App\Movimiento::create([
                    
                    'tipo' => 3, //pago de sobrepeso
                    'facturar' => 0, //no
                    'facturado' => 0, //no
                    'total' => $sobrepesos[$i]->total,
                    'saldo' => $usuario->saldo,
                    'usuario_id' => $usuario->id,
                    'estado_pago' => 'Aprobado',
                    'api_tipo_pago' => 'Saldo',
                    'conekta_id' => null,
                    'servicio_id' => null,
                    'guia_id' => null,
                    'sobrepeso_id' => $sobrepesos[$i]->id,

                ]);

            }
        }

        return 0;      
       
    }

    public function getDocumentacionApi(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->validado == 1) {
            return response()->json([
                'message'=>'Usuario validado.',
                'documentacion'=>'https://api.internow.com.mx/archivos_uploads/documentacionGuiasAPI.pdf'
            ], 200);
        }else{
            return response()->json([
                'message'=>'Usuario no validado.',
                'documentacion'=>''
            ], 200);
        }
        
    }

    public function updatePassword(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //Admin
        if($usuario->tipo_usuario == 1){
            return response()->json(['error'=>'Permisos inválidos.'], 404);
        }
        
        // Listado de campos recibidos teóricamente.
        $password=$request->input('password'); 

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if ($password != null && $password != '')
        {
            $usuario->password = Hash::make($password);
            $bandera=true;
        }

        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Password actualizado con éxito'], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar.'], 500);
            }        
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún dato.'],500);
        }
    }

    public function emailRecoverPassword(Request $request)
    {    

        $usuario = \App\User::where('email',$request->input('email'))->first();
        if(!$usuario){
            return response()->json(['error'=>'Usuario no encontrado'], 404);
        }

        //Admin
        if($usuario->tipo_usuario == 1){
            return response()->json(['error'=>'Permisos inválidos.'], 404);
        }

        try{   

            // Backup your default mailer
            $backup = Mail::getSwiftMailer();

            // Setup your gmail mailer
            $transport = Swift_SmtpTransport::newInstance('mail.bennuu.mx', 465, 'ssl');
            $transport->setUsername('hola@bennuu.mx');
            $transport->setPassword('{gU_$HU$gx+n');

            $gmail = new Swift_Mailer($transport);

            // Set the mailer as gmail
            Mail::setSwiftMailer($gmail);

            $subject = 'Restaurar contraseña';

            //$correo = 'tonii.jaam@gmail.com';
            //$correo = 'ramirez.fred@hotmail.com';
            //$correo = 'ramirez.fred016@gmail.com';
            $correo = $usuario->email;

            if (!$token = JWTAuth::fromUser($usuario)) {
                return response()->json(['error' => 'could_not_create_token'], 401);
            }

            $usuario = JWTAuth::toUser($token);

            $link = 'https://bennuu.mx/#/pages-simples/recover-password/'.$token;

            //$short_link = $this->shortenURL($link);

            $data = array(
                'link' => $link,
            );

            //Enviamos el correo 
            Mail::send('emails.recover_password', $data, function($msj) use ($correo,$subject){
                $msj->from('hola@bennuu.mx', 'Bennuu');
                $msj->subject($subject);
                $msj->to($correo);
            });

        }catch (Exception $e) {
            return response()->json(['error'=>'Error al enviar email, verifique que el email sea válido.'],500);
        }

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return response()->json([
            'message'=>'Te hemos enviado un email con los pasos para restablecer tu contraseña.',
            //'token' => $token,
            'link' => $link,
            //'short_link' => $short_link,
        ], 200);


    }

    public function shortenURL_Original($url)
    {
        $apiUrl = 'https://is.gd/api.php';
        $response = file_get_contents($apiUrl . '?longurl=' . urlencode($url));

        // Verificar si se obtuvo una respuesta válida
        if (filter_var($response, FILTER_VALIDATE_URL)) {
            return $response; // Devuelve el enlace acortado
        } else {
            // Manejar el error en caso de no obtener un enlace acortado válido
            return $url; // Devuelve la URL original sin acortar
        }
    }

    public function shortenURL($url)
    {
        $apiUrl = 'https://is.gd/api.php';

        // Inicializar cURL
        $ch = curl_init();

        // Configurar opciones de cURL
        curl_setopt($ch, CURLOPT_URL, $apiUrl . '?longurl=' . urlencode($url));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Tiempo de espera opcional

        // Ejecutar la solicitud cURL
        $response = curl_exec($ch);

        // Verificar si hubo errores en la ejecución de cURL
        if ($response === false) {
            //\Log::error('cURL error: ' . curl_error($ch));
            curl_close($ch);
            return $url; // Devuelve la URL original en caso de error
        }

        // Cerrar la sesión de cURL
        curl_close($ch);

        // Verificar si se obtuvo una respuesta válida
        if (filter_var($response, FILTER_VALIDATE_URL)) {
            return $response; // Devuelve el enlace acortado
        } else {
            // Manejar el error en caso de no obtener un enlace acortado válido
            return $url; // Devuelve la URL original sin acortar
        }
    }

    public function updateComision(Request $request, $usuario_id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        // Primero comprobaremos si estamos recibiendo todos los campos.
        $validator = Validator::make($request->all(),[
            //'comision'=>'required|numeric',
            'pass_config'=>'required|string'
        ]);
        if ($validator->fails()) { 
            return response()->json(['error'=>'Error de validación',
                'detalle'=>$validator->errors(),
            ],500);
        }

        if($admin->pass_config != md5($request->input('pass_config'))){
            return response()->json(['error' => 'Password inválido.'], 401);
        }

        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($usuario_id);

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado.'], 404);
        }    
        
        // Listado de campos recibidos teóricamente.
        $comision=$request->input('comision');
        $comision2=$request->input('comision2');
        $tipo_comision=$request->input('tipo_comision');
        $tipo_comision2=$request->input('tipo_comision2');

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if (($comision != null && $comision!='') || $comision === 0)
        {
            $usuario->comision = intval($comision);
            $bandera=true;
        }

        if ($tipo_comision == 'fijo' || $tipo_comision == 'porcentaje' || $tipo_comision == 'adicional')
        {
            $usuario->tipo_comision = $tipo_comision;
            $bandera=true;
        }

        if (($comision2 != null && $comision2!='') || $comision2 === 0)
        {
            $usuario->comision2 = intval($comision2);
            $bandera=true;
        }

        if ($tipo_comision2 == 'fijo' || $tipo_comision2 == 'porcentaje' || $tipo_comision2 == 'adicional')
        {
            $usuario->tipo_comision2 = $tipo_comision2;
            $bandera=true;
        }
       
        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Usuario actualizado.',
                 'usuario'=>$usuario], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar el usuario.'], 500);
            }           
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún al usuario.'],500);
        }
    }

    public function storeArchivos(Request $request)
    {

        return 1;
        
        $clientes = \App\User::
            select('id','created_at','email')
            ->orderBy('id', 'desc')
            ->get();

        for ($i=0; $i < count($clientes); $i++) { 
            //para los documentos
            $newArchivo=\App\Archivo::create([
                
                'usuario_id' => $clientes[$i]->id,
                'ine' => null,
                'csf' => null,
                'cd' => null,
                'contrato' => null,

            ]); 
        }

        return response()->json([
            'clientes'=>$clientes,
        ], 200);
    }

    public function storeArchivo(Request $request, $archivo_id, $flag_archivo)
    {

        if (!$request->hasFile('archivo')) {
            return response()->json(['error'=>'Archivo no detectado.'], 422);
        }

        $obj=\App\Archivo::find($archivo_id);
        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Registro no encontrado.'], 404);
        }  

        $fileName = 'pdf_' . uniqid() . '.pdf';
        
        $destinationPath = public_path().'/archivos_uploads/documents/';
        $request->file('archivo')->move($destinationPath,$fileName);

        // Obtiene la URL del archivo guardado
        $url = asset('archivos_uploads/documents/' . $fileName);

        if($flag_archivo == 1){
          $obj->ine = $url;
          $obj->save();
        }else if($flag_archivo == 2){
          $obj->csf = $url;
          $obj->save();
        }else if($flag_archivo == 3){
          $obj->cd = $url;
          $obj->save();
        }else if($flag_archivo == 4){
          $obj->contrato = $url;
          $obj->save();
        }

        return response()->json([
            'message'=>'Archivo cargado y configurado con éxito.',
            'url'=>$url,
            'fileName'=>$fileName,
         ], 200);
    }

    public function getArchivo($usuario_id)
    {

        $obj=\App\Archivo::where('usuario_id',$usuario_id)->first();
        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Archivo no encontrado.'], 404);
        }  

        return response()->json([
            'archivo'=>$obj,
         ], 200);
    }

    public function getPaqueterias(Request $request,$usuario_id)
    {
        $validator = \Validator::make($request->all(), [
            'tipo' => 'required|integer|in:1,2'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'El campo tipo es obligatorio y debe ser 1 o 2.',
                'error' => 'El campo tipo es obligatorio y debe ser 1 o 2.',
                'errors' => $validator->errors()
            ], 422);
        }

        $coleccion=\App\Paqueteria::
            where('usuario_id',$usuario_id)
            ->whereNotNull('api')
            ->where('tipo',$request->input('tipo'))
            ->get();

        return response()->json([
            'success' => true,
            'data'=>$coleccion,
        ], 200);
    }

    public function updatePaqueterias(Request $request)
    {

        $configuraciones = $request->all(); // esperamos un array de objetos

        foreach ($configuraciones as $item) {
            // Validación por cada entrada (puedes mover esto a un FormRequest si prefieres)
            $validator = \Validator::make($item, [
                'usuario_id'      => 'required|integer',
                'api'             => 'required|integer',
                'tipo'            => 'required|integer',
                'Estafeta'        => 'boolean',
                'RedPack'         => 'boolean',
                '_99Minutos'      => 'boolean',
                'AmPm'            => 'boolean',
                'PaqueteExpress'  => 'boolean',
                'FedEx'           => 'boolean',
                'JTExpress'       => 'boolean',
                'DHL'             => 'boolean',
                'TresGuerras'     => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                    'message' => 'Error en la validación de configuraciones.',
                    'error' => 'Error en la validación de configuraciones.'
                ], 422);
            }

            // Guardar o actualizar
            \App\Paqueteria::updateOrCreate(
                [
                    'usuario_id' => $item['usuario_id'],
                    'api'        => $item['api'],
                    'tipo'       => $item['tipo'],
                ],
                [
                    'Estafeta'        => array_get($item, 'Estafeta', 0),
                    'RedPack'         => array_get($item, 'RedPack', 0),
                    '_99Minutos'      => array_get($item, '_99Minutos', 0),
                    'AmPm'            => array_get($item, 'AmPm', 0),
                    'PaqueteExpress'  => array_get($item, 'PaqueteExpress', 0),
                    'FedEx'           => array_get($item, 'FedEx', 0),
                    'JTExpress'       => array_get($item, 'JTExpress', 0),
                    'DHL'             => array_get($item, 'DHL', 0),
                    'TresGuerras'     => array_get($item, 'TresGuerras', 0),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Configuración guardada correctamente.',
        ], 200);
    }

    public function destroyCuenta($id)
    {
        
        $usuario=\App\User::find($id);

        if (!$usuario)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado.'], 404);
        } 

        // if($usuario->rol == 0){
        //     return response()->json(['error'=>'Permisos inválidos.'], 401);
        // }

        //Cliente
        // if($usuario->rol != 1){
        //     return response()->json(['error'=>'Solo se puden eliminar cuentas de clientes.'], 401);
        // }

        // Eliminamos el usuario
        // $usuario->delete();

        $usuario->status = 0;
        $usuario->flag_eliminado = 1;
        $usuario->save();

        return response()->json(['message'=>'Se ha eliminado correctamente la cuenta.'], 200);
    }

    public function update(Request $request, $usuario_id)
    {
        // $resp = $this->_autenticarAdminCrud($request);
        // if ($resp['status'] == 200) {
        //     $admin = $resp['user'];
        // }else{
        //    return response()->json(['error'=>$resp['error']], $resp['status']); 
        // }

        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($usuario_id);

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado.'], 404);
        }    
        
        // Listado de campos recibidos teóricamente.
        $nombre=$request->input('nombre'); 
        $email=$request->input('email'); 
        $password=$request->input('password'); 

        // Creamos una bandera para controlar si se ha modificado algún dato.
        $bandera = false;

        // Actualización parcial de campos.
        if ($nombre != null && $nombre != '')
        {
            $usuario->nombre = $nombre;
            $bandera=true;
        }

        if ($email != null && $email!='')
        {
            $aux = \App\User::whereNull('flag_eliminado')
                ->where('email', $request->input('email'))
                ->where('id', '<>', $usuario->id)->get();

            if(count($aux)!=0){
               // Devolvemos un código 409 Conflict. 
                return response()->json(['error'=>'Ya existe otro usuario con ese email.'], 409);
            }

            $usuario->email = $email;
            $bandera=true;
        }

        if ($password != null && $password!='')
        {
            $usuario->password = Hash::make($request->input('password'));
            $bandera=true;
        }
       
        if ($bandera)
        {
            // Almacenamos en la base de datos el registro.
            if ($usuario->save()) {
                return response()->json(['message'=>'Usuario actualizado.',
                 'usuario'=>$usuario], 200);
            }else{
                return response()->json(['error'=>'Error al actualizar el usuario.'], 500);
            }           
        }
        else
        {
            // Se devuelve un array error con los error encontrados y cabecera HTTP 304 Not Modified – [No Modificada] Usado cuando el cacheo de encabezados HTTP está activo
            // Este código 304 no devuelve ningún body, así que si quisiéramos que se mostrara el mensaje usaríamos un código 200 en su lugar.
            return response()->json(['error'=>'No se ha modificado ningún al usuario.'],500);
        }
    }

    public function catalogoClientes(Request $request)
    {
        $termino = $request->input('termino');

        $clientes = \App\User::select('id','email')
            ->where("email", "like", '%'.$termino.'%')
            ->where('tipo_usuario', 2)
            ->whereNull('flag_eliminado')
            ->whereNull('padre_id')
            ->get();

        return response()->json(['clientes'=>$clientes], 200);
    }

    public function emailAdminNewUser($user_id,$correo)
    {      
        $obj = \App\User::find($user_id);

        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado'], 404);
        } 

        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.bennuu.mx', 465, 'ssl');
        $transport->setUsername('hola@bennuu.mx');
        $transport->setPassword('{gU_$HU$gx+n');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Nuevo Usuario';

        //$correo = 'ventas@bennuu.mx';
        //$correo = 'ramirez.fred@hotmail.com';

        $data = array(
            'nombre' => $obj->nombre,
            'email' => $obj->email,
        );

        //Enviamos el correo 
        Mail::send('emails.admin_new_user', $data, function($msj) use ($correo,$subject){
            $msj->from('hola@bennuu.mx', 'Bennuu');
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }

    public function emailUserBienvenida($user_id)
    {      
        $obj = \App\User::find($user_id);

        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado'], 404);
        } 

        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.bennuu.mx', 465, 'ssl');
        $transport->setUsername('hola@bennuu.mx');
        $transport->setPassword('{gU_$HU$gx+n');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Registro Bennuu';

        $correo = $obj->email;

        $data = array(
            'nombre' => $obj->nombre,
            'email' => $obj->email,
        );

        //Enviamos el correo 
        Mail::send('emails.bienvenida_user', $data, function($msj) use ($correo,$subject){
            $msj->from('hola@bennuu.mx', 'Bennuu');
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }

    public function emailAdminNewSubUser($user_id,$correo,$padre_email)
    {      
        $obj = \App\User::find($user_id);

        if (!$obj)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Usuario no encontrado'], 404);
        } 

        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.bennuu.mx', 465, 'ssl');
        $transport->setUsername('hola@bennuu.mx');
        $transport->setPassword('{gU_$HU$gx+n');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Nuevo Subusuario';

        //$correo = 'ventas@bennuu.mx';
        //$correo = 'ramirez.fred@hotmail.com';

        $data = array(
            'padre_email' => $padre_email,
            'nombre' => $obj->nombre,
            'email' => $obj->email,
        );

        //Enviamos el correo 
        Mail::send('emails.admin_new_sub_user', $data, function($msj) use ($correo,$subject){
            $msj->from('hola@bennuu.mx', 'Bennuu');
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }
    
}
