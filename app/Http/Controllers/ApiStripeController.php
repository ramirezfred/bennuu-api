<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\BlackListTrait;

use DateTime;

date_default_timezone_set('America/Mexico_City');

use Carbon\Carbon;

class ApiStripeController extends Controller
{

    //pruebas
    //public $key_pk = "";
    //public $key_sk = "";
    //produccion
    public $key_pk = "";
    public $key_sk = "";

    use UtilitiesTrait;
    use BlackListTrait;

    public function postOrderStripe(Request $request)
    {
        if(!$request->has('pedido_id') && !$request->has('servicio_id')){
            // Devolvemos un código 403 Acceso prohibido.
            return response()->json(['error'=>'Para poder realizar pagos con tarjeta debes actualizar tu aplicación.'], 403);
        }
        
        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($request->input('usuario_id'));

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'No existe el usuario con id '.$request->input('usuario_id')], 404);
        }
        
        //Si esta banneado no dejar hacer el pago
        if($usuario->status == 'OFF' || $usuario->status == ''){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Esta operación no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
        } 
        if(!$usuario->validado || $usuario->validado == 0){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Valida tu cuenta para acceder a esta operación.'], 403);
        } 
        if(!$this->validarMulticuentaTrait($usuario->token_notificacion,$usuario->created_at)){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Contactar a soporte. Cuenta inválida'], 403);
        } 
        if(!$this->validarIPTrait(request()->ip())){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Ip inválida'], 403);
        }
        if(!$this->validarTokenNotifTrait($usuario->token_notificacion)){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Dispositivo inválido'], 403);
        }

        $obj_operacion = null;
        
        if($request->has('pedido_id')){
            if ($request->input('pedido_id') != null && $request->input('pedido_id') !='')
            { 
                $pedido=\App\Pedido::find($request->input('pedido_id'));
                if (count($pedido)==0)
                {
                    // Devolvemos error codigo http 404
                    return response()->json(['error'=>'No existe el pedido con id '.$request->input('pedido_id')], 404);
                }  

                //buscar los pagos asociados  
                $tdd_tdc = \App\Tdd_Tdc::
                    where('pedido_id', $request->input('pedido_id'))
                    ->where('api', 1)
                    ->get();

                $fechaActual = new DateTime("now");
                //$fechaActual = new DateTime('2022-02-10 15:00:00');
                $fechaActual = $fechaActual->format('Y-m-d H:i:s');

                //crear si es el primer intento
                if(count($tdd_tdc)==0){

                    $nuevoObj=\App\Tdd_Tdc::create([
                        'usuario_id' => $request->input('usuario_id'),
                        'pedido_id' => $request->input('pedido_id'),
                        'servicio_id' => null,
                        'terminacion' => null,
                        'count' => 1,
                        'last_intento' => $fechaActual,
                        'api' => 1,
                        'operacion' => null,

                    ]);

                    $obj_operacion = $nuevoObj;
                }
                //tratar el contador de intentos
                else{
                    $tdd_tdc_obj = $tdd_tdc[0];

                    $tdd_tdc_obj->count = $tdd_tdc_obj->count + 1;
                    $tdd_tdc_obj->last_intento = $fechaActual;
                    $tdd_tdc_obj->save();

                    $obj_operacion = $tdd_tdc_obj;

                    if($tdd_tdc_obj->count >= 3){
                        DB::table('usuarios')
                            ->where('id', $pedido->usuario_id)
                            ->update(['status' => 'OFF']);

                        // Devolvemos un código 403 Acceso prohibido.
                        // return response()->json(['error'=>'Lo sentimos. El pago con tarjeta (TDD/TDC) no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
                        return response()->json(['error'=>''], 403);
                    }
                    
                     
                }
                    
            }
        }

        if($request->has('servicio_id')){
            if ($request->input('servicio_id') != null && $request->input('servicio_id') !='')
            {                 
                $servicio=\App\Servicio::find($request->input('servicio_id'));
                if (count($servicio)==0)
                {
                    // Devolvemos error codigo http 404
                    return response()->json(['error'=>'No existe el servicio con id '.$request->input('servicio_id')], 404);
                }  

                //buscar los pagos asociados  
                $tdd_tdc = \App\Tdd_Tdc::
                    where('servicio_id', $request->input('servicio_id'))
                    ->where('api', 1)
                    ->get();

                $fechaActual = new DateTime("now");
                //$fechaActual = new DateTime('2022-02-10 15:00:00');
                $fechaActual = $fechaActual->format('Y-m-d H:i:s');

                //crear si es el primer intento
                if(count($tdd_tdc)==0){

                    $nuevoObj=\App\Tdd_Tdc::create([
                        'usuario_id' => $request->input('usuario_id'),
                        'pedido_id' => null,
                        'servicio_id' => $request->input('servicio_id'),
                        'terminacion' => null,
                        'count' => 1,
                        'last_intento' => $fechaActual,
                        'api' => 1,
                        'operacion' => null,

                    ]);


                    $obj_operacion = $nuevoObj;
                }
                //tratar el contador de intentos
                else{
                    $tdd_tdc_obj = $tdd_tdc[0];

                    $tdd_tdc_obj->count = $tdd_tdc_obj->count + 1;
                    $tdd_tdc_obj->last_intento = $fechaActual;
                    $tdd_tdc_obj->save();

                    $obj_operacion = $tdd_tdc_obj;

                    if($tdd_tdc_obj->count >= 3){
                        DB::table('usuarios')
                            ->where('id', $servicio->usuario_id)
                            ->update(['status' => 'OFF']);

                        // Devolvemos un código 403 Acceso prohibido.
                        // return response()->json(['error'=>'Lo sentimos. El pago con tarjeta (TDD/TDC) no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
                        return response()->json(['error'=>''], 403);
                    }
                    
                     
                }
            }  
        }

        //Armando la peticion cURL
        /* $fields = array(
            "amount" => 2000,
            //"currency" => 'usd',
            "currency" => 'mxn',
            "description" => 'Example charge',
            "source" => 'tok_mastercard',
            "metadata" => array(
                'pedido_id' => 6735,
                'usuario_id' => 2000,
            ),    
        ); */

        $fields = array(
            "amount" => $request->input('amount'),
            "currency" => 'mxn',
            "description" => $request->input('description'),
            "source" => $request->input('source'),
            "metadata" => array(
                'pedido_id' => $request->input('pedido_id'),
                'servicio_id' => $request->input('servicio_id'),
                'usuario_id' => $request->input('usuario_id'),
            ),    
        );
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/charges");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $stripe = json_decode($response);


        if (property_exists($stripe, 'object')) {

            //Verificar el status del pago
            $status = null;
            if($stripe->object == 'charge'){
                $status = $stripe->status;
            }
            //actualizar el status de la operacion
            $operacion = 0;
            if($status != 'succeeded'){
                $operacion = 0;
            }else if($status == 'succeeded'){
                $operacion = 1;
            }

            $obj_operacion->operacion = $operacion;
            $obj_operacion->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\Tdd_Tdc::
                where('usuario_id', $request->input('usuario_id'))
                ->where('operacion', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $request->input('usuario_id'))
                    ->update(['status' => 'OFF']);

                $this->banearTrait($usuario->id,request()->ip(),$usuario->token_notificacion);

                return response()->json([
                    'error'=>'Pago no procesado.',
                    'stripe'=>$stripe
                ], 409);

            }

            return response()->json(['stripe'=>$stripe], 200);

        }else{  

            $obj_operacion->operacion = 0;
            $obj_operacion->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\Tdd_Tdc::
                where('usuario_id', $request->input('usuario_id'))
                ->where('operacion', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $request->input('usuario_id'))
                    ->update(['status' => 'OFF']);

                $this->banearTrait($usuario->id,request()->ip(),$usuario->token_notificacion);

            }         

            return response()->json([
                'error'=>'Error conectar con Stripe.',
                'stripe'=>$stripe
            ], 409);
        }


        //return response()->json(['stripe'=>$stripe], 200);

    }

    public function reembolsoOrderStripe(Request $request, $pedido_id)
    {
        //Proteger acceso
        /* $autenticado_response = $this->autenticarAdminCRUD($request);
        $autenticado_aux = json_decode($autenticado_response);
        if($autenticado_aux->status != 200){
            return response()->json(['error'=>$autenticado_aux->error], $autenticado_aux->status);
        } */

        $pedido=\App\Pedido::find($pedido_id);

        if (count($pedido)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'No existe el pedido con id '.$pedido_id], 404);
        }

        //Proteger acceso
        $autenticado_response = $this->autenticarAdminCRUD($request);
        $autenticado_aux = json_decode($autenticado_response);
        if($autenticado_aux->status != 200){
            // return response()->json(['error'=>$autenticado_aux->error], $autenticado_aux->status);
            //Proteger acceso
            $autenticado_response = $this->autenticarUserCRUD($request, $pedido->usuario_id);
            $autenticado_aux = json_decode($autenticado_response);
            if($autenticado_aux->status != 200){
                return response()->json(['error'=>$autenticado_aux->error], $autenticado_aux->status);
            }
        }

        /* return response()->json([
            'pedido'=>$pedido
        ], 200); */

        if ($pedido->api_tipo_pago != 'TDD/TDC') {
            // Devolvemos un código 409 Conflict.
            return response()->json(['error'=>'El pago de esta orden no fué hecho con tarjeta (TDD/TDC).'], 409);
        }

        if ($pedido->stripe_id == null || $pedido->stripe_id == '') {
            // Devolvemos un código 409 Conflict.
            return response()->json(['error'=>'No se puede reembolsar la orden porque no está asociada a Stripe.'], 409);
        }else{
            $stripe_id = $pedido->stripe_id;
        }

        if ($pedido->bandera_reembolso == 1) {
            // Devolvemos un código 409 Conflict.
            return response()->json(['error'=>'Esta orden ya fué reembolsada.'], 409);
        }

        $fields = array(
            "charge" => $stripe_id,    
        );
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/refunds");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $stripe = json_decode($response);

        if (property_exists($stripe, 'object')) {

            if ($stripe->object == 'refund') {

                $pedido->bandera_reembolso = 1;
                $pedido->save();

                return response()->json([
                    'message'=>'Orden reembolsada.',
                    'stripe'=>$stripe
                ], 200);
            }else{
                return response()->json([
                    'error'=>'Error al reembolsar.',
                    'stripe'=>$stripe
                ], 409);
            }       

        }else{
            return response()->json([
                'error'=>'Error al conectar con Stripe.',
                'stripe'=>$stripe
            ], 409);
        }

    }

    public function postCustomerStripe($name, $email, $phone, $usuario_id)
    {

        $fields = array(
            "name" => $name,
            "email" => $email,
            "phone" => $phone,
            "description" => "Customer Goopy",
            "metadata" => array(
                'usuario_id' => $usuario_id,
            ),    
        );
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/customers");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        //$stripe = json_decode($response);

        return $response;

    }
  
        public function postCardStripe(Request $request)
    {

        //Proteger acceso
        $autenticado_response = $this->autenticarUser($request, $request->input('usuario_id'));
        $autenticado_aux = json_decode($autenticado_response);
        if($autenticado_aux->status != 200){
            return response()->json(['error'=>$autenticado_aux->error], $autenticado_aux->status);
        }
        
        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($request->input('usuario_id'));

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'No existe el usuario con id '.$request->input('usuario_id')], 404);
        }

        $stripe_customer_id = null;

        $stripe_obj = $this->postCustomerStripe(
            $usuario->nombre,
            $usuario->email,
            $usuario->telefono,
            $usuario->id
        );

        $stripe_obj = json_decode($stripe_obj);

        if (property_exists($stripe_obj, 'id')) {

            $stripe_customer_id = $stripe_obj->id;

        }else{
            return response()->json([
                'error'=>'Error al conectar con Stripe.',
                'stripe'=>$stripe_obj
            ], 409);
        }
        

        $fields = array(
            "source" => $request->input('source'),
            "metadata" => array(
                'usuario_id' => $request->input('usuario_id'),
            ),    
        );
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/customers/".$stripe_customer_id."/sources");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $stripe = json_decode($response);


        if (property_exists($stripe, 'id')) {

            //verificar si ya existe la tarjeta en goopy
            $tarjeta_count = \App\Tarjeta::
                where('last4', $stripe->last4)
                ->where('brand', $stripe->brand)
                ->where('titular', $request->input('titular'))
                ->where('cvv', $request->input('cvv'))
                ->where('exp_month', $stripe->exp_month)
                ->where('exp_year', $stripe->exp_year)
                ->count();

            if ($tarjeta_count > 0) {

                $this->deleteCustomerStripe($stripe_customer_id);
                
                // Devolvemos un código 409 Conflict.
                return response()->json(['error'=>'Su tarjeta ya está en uso.'], 409);
            }else{

                //guardar tarjeta
                $nuevaTarjeta=\App\Tarjeta::create([
                    'usuario_id'=>$request->input('usuario_id'),
                    'api'=>1,
                    'last4'=>$stripe->last4,
                    'brand'=>$stripe->brand,
                    'cvv'=>$request->input('cvv'),
                    'exp_month'=>$stripe->exp_month,
                    'exp_year'=>$stripe->exp_year,
                    'titular'=>$request->input('titular'),
                    'laundry'=>$request->input('laundry'),
                    'stripe_customer_id'=>$stripe_customer_id,
                    'source'=>$request->input('source'),
                    'card_id'=>$stripe->id,
                ]);
                

                return response()->json(['stripe'=>$stripe], 200);
            }

        }else{  
                    
            return response()->json([
                'error'=>'Error conectar con Stripe.',
                'stripe'=>$stripe
            ], 409);
        }


        //return response()->json(['stripe'=>$stripe], 200);

    }

    public function deleteCustomerStripe($customer_id)
    {

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/customers/".$customer_id);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        //$stripe = json_decode($response);

        return $response;

    }

    public function postOrderStripeTarjetaSave(Request $request)
    {
        if(!$request->has('pedido_id') && !$request->has('servicio_id')){
            // Devolvemos un código 403 Acceso prohibido.
            return response()->json(['error'=>'Para poder realizar pagos con tarjeta debes actualizar tu aplicación.'], 403);
        }
        
        // Comprobamos si el usuario que nos están pasando existe o no.
        $usuario=\App\User::find($request->input('usuario_id'));

        if (count($usuario)==0)
        {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'No existe el usuario con id '.$request->input('usuario_id')], 404);
        }
        
        //Si esta banneado no dejar hacer el pago
        if($usuario->status == 'OFF' || $usuario->status == ''){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Esta operación no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
        } 
        if(!$usuario->validado || $usuario->validado == 0){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Valida tu cuenta para acceder a esta operación.'], 403);
        } 
        if(!$this->validarMulticuentaTrait($usuario->token_notificacion,$usuario->created_at)){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Contactar a soporte. Cuenta inválida'], 403);
        } 
        if(!$this->validarIPTrait(request()->ip())){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Ip inválida'], 403);
        }
        if(!$this->validarTokenNotifTrait($usuario->token_notificacion)){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Dispositivo inválido'], 403);
        }

        $tarjeta = \App\Tarjeta::
            where('stripe_customer_id', $request->input('customer'))
            ->first();

        if (!$tarjeta) {
            // Devolvemos error codigo http 404
            return response()->json(['error'=>'Tarjeta no encontrada'], 404);
        }

        //fecha actual
        $dt = Carbon::now();

        /*if ($dt->year > $tarjeta->exp_year ||
         ($dt->year >= $tarjeta->exp_year && $dt->month >= $tarjeta->exp_month)) {
            // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Tarjeta vencida'], 403);
        }*/

        $obj_operacion = null;
        
        if($request->has('pedido_id')){
            if ($request->input('pedido_id') != null && $request->input('pedido_id') !='')
            { 
                $pedido=\App\Pedido::find($request->input('pedido_id'));
                if (count($pedido)==0)
                {
                    // Devolvemos error codigo http 404
                    return response()->json(['error'=>'No existe el pedido con id '.$request->input('pedido_id')], 404);
                }  

                //buscar los pagos asociados  
                $tdd_tdc = \App\Tdd_Tdc::
                    where('pedido_id', $request->input('pedido_id'))
                    ->where('api', 1)
                    ->get();

                $fechaActual = new DateTime("now");
                //$fechaActual = new DateTime('2022-02-10 15:00:00');
                $fechaActual = $fechaActual->format('Y-m-d H:i:s');

                //crear si es el primer intento
                if(count($tdd_tdc)==0){

                    $nuevoObj=\App\Tdd_Tdc::create([
                        'usuario_id' => $request->input('usuario_id'),
                        'pedido_id' => $request->input('pedido_id'),
                        'servicio_id' => null,
                        'terminacion' => null,
                        'count' => 1,
                        'last_intento' => $fechaActual,
                        'api' => 1,
                        'operacion' => null,

                    ]);

                    $obj_operacion = $nuevoObj;
                }
                //tratar el contador de intentos
                else{
                    $tdd_tdc_obj = $tdd_tdc[0];

                    $tdd_tdc_obj->count = $tdd_tdc_obj->count + 1;
                    $tdd_tdc_obj->last_intento = $fechaActual;
                    $tdd_tdc_obj->save();

                    $obj_operacion = $tdd_tdc_obj;

                    if($tdd_tdc_obj->count >= 3){
                        DB::table('usuarios')
                            ->where('id', $pedido->usuario_id)
                            ->update(['status' => 'OFF']);

                        // Devolvemos un código 403 Acceso prohibido.
                        // return response()->json(['error'=>'Lo sentimos. El pago con tarjeta (TDD/TDC) no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
                        return response()->json(['error'=>''], 403);
                    }
                    
                     
                }
                    
            }
        }

        if($request->has('servicio_id')){
            if ($request->input('servicio_id') != null && $request->input('servicio_id') !='')
            {                 
                $servicio=\App\Servicio::find($request->input('servicio_id'));
                if (count($servicio)==0)
                {
                    // Devolvemos error codigo http 404
                    return response()->json(['error'=>'No existe el servicio con id '.$request->input('servicio_id')], 404);
                }  

                //buscar los pagos asociados  
                $tdd_tdc = \App\Tdd_Tdc::
                    where('servicio_id', $request->input('servicio_id'))
                    ->where('api', 1)
                    ->get();

                $fechaActual = new DateTime("now");
                //$fechaActual = new DateTime('2022-02-10 15:00:00');
                $fechaActual = $fechaActual->format('Y-m-d H:i:s');

                //crear si es el primer intento
                if(count($tdd_tdc)==0){

                    $nuevoObj=\App\Tdd_Tdc::create([
                        'usuario_id' => $request->input('usuario_id'),
                        'pedido_id' => null,
                        'servicio_id' => $request->input('servicio_id'),
                        'terminacion' => null,
                        'count' => 1,
                        'last_intento' => $fechaActual,
                        'api' => 1,
                        'operacion' => null,

                    ]);


                    $obj_operacion = $nuevoObj;
                }
                //tratar el contador de intentos
                else{
                    $tdd_tdc_obj = $tdd_tdc[0];

                    $tdd_tdc_obj->count = $tdd_tdc_obj->count + 1;
                    $tdd_tdc_obj->last_intento = $fechaActual;
                    $tdd_tdc_obj->save();

                    $obj_operacion = $tdd_tdc_obj;

                    if($tdd_tdc_obj->count >= 3){
                        DB::table('usuarios')
                            ->where('id', $servicio->usuario_id)
                            ->update(['status' => 'OFF']);

                        // Devolvemos un código 403 Acceso prohibido.
                        // return response()->json(['error'=>'Lo sentimos. El pago con tarjeta (TDD/TDC) no está disponible para ti. Ponte en contacto con Soporte para solucionarlo.'], 403);
                        return response()->json(['error'=>''], 403);
                    }
                    
                     
                }
            }  
        }

        //Armando la peticion cURL
        /* $fields = array(
            "amount" => 2000,
            //"currency" => 'usd',
            "currency" => 'mxn',
            "description" => 'Example charge',
            "source" => 'tok_mastercard',
            "metadata" => array(
                'pedido_id' => 6735,
                'usuario_id' => 2000,
            ),    
        ); */

        $fields = array(
            "amount" => $request->input('amount'),
            "currency" => 'mxn',
            "description" => $request->input('description'),
            "source" => $request->input('source'),
            "customer" => $request->input('customer'),
            "metadata" => array(
                'pedido_id' => $request->input('pedido_id'),
                'servicio_id' => $request->input('servicio_id'),
                'usuario_id' => $request->input('usuario_id'),
            ),    
        );
            
        //$fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/charges");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
            /* 'Authorization: Bearer '.$this->key_sk, */
            'Authorization: Basic '.base64_encode($this->key_sk.":")
        ));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $stripe = json_decode($response);


        if (property_exists($stripe, 'object')) {

            //Verificar el status del pago
            $status = null;
            if($stripe->object == 'charge'){
                $status = $stripe->status;
            }
            //actualizar el status de la operacion
            $operacion = 0;
            if($status != 'succeeded'){
                $operacion = 0;
            }else if($status == 'succeeded'){
                $operacion = 1;
            }

            $obj_operacion->operacion = $operacion;
            $obj_operacion->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\Tdd_Tdc::
                where('usuario_id', $request->input('usuario_id'))
                ->where('operacion', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $request->input('usuario_id'))
                    ->update(['status' => 'OFF']);

                $this->banearTrait($usuario->id,request()->ip(),$usuario->token_notificacion);

                return response()->json([
                    'error'=>'Pago no procesado.',
                    'stripe'=>$stripe
                ], 409);

            }

            return response()->json(['stripe'=>$stripe], 200);

        }else{  

            $obj_operacion->operacion = 0;
            $obj_operacion->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\Tdd_Tdc::
                where('usuario_id', $request->input('usuario_id'))
                ->where('operacion', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $request->input('usuario_id'))
                    ->update(['status' => 'OFF']);

                $this->banearTrait($usuario->id,request()->ip(),$usuario->token_notificacion);

            }         

            return response()->json([
                'error'=>'Error conectar con Stripe.',
                'stripe'=>$stripe
            ], 409);
        }


        //return response()->json(['stripe'=>$stripe], 200);

    }

}
