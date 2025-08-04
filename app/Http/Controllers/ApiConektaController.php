<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use DateTime;
use DateInterval;

use Mail;
use Session;
use Redirect;
use Swift_SmtpTransport;
use Swift_Mailer;

use App\Http\Traits\UtilitiesTrait;
use App\Http\Traits\BlackListTrait;

date_default_timezone_set('America/Mexico_City');

use Carbon\Carbon;

class ApiConektaController extends Controller
{
    //produccion
    //public $key_servicios = "key_31mYREgJNGFjwiRSMW0ghx3"; //vieja
    public $key_servicios = "key_9x7I70ICH96Uv3ACYKrBdb8";
    //pruebas
    // public $key_servicios = "key_LtGFYFRqrKrYchrXBRHVdA";
    
    use UtilitiesTrait;
    use BlackListTrait;
   
    public function postCustomerConekta($name, $email, $phone, $reference, $random_key, $token_id, $key)
    {
        
        //Armando la peticion cURL
        $fields = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            "metadata" => array(
                'reference' => $reference,
                'random_key' => $random_key,
            ),
            "payment_sources" => array(
                array(
                'type' => 'card', 
                'token_id' => $token_id,
                )
            )
        );
            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.conekta.io/customers");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/vnd.conekta-v2.0.0+json',
            'Content-Type: application/json; charset=utf-8',
            'Authorization: Basic '.base64_encode($key.":")
        ));
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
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

    public function postOrderConekta(Request $request)
    {
        if(!$this->_validarIp(request()->ip())){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Ip inválida. Escríbenos a nuestro WhatsApp.'], 500);
        }

        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->status != 1) {
            return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        }

        $servicio=\App\Servicio::find($request->input('servicio_id'));
        if (count($servicio)==0)
        {
            return response()->json(['error'=>'No existe el servicio con id '.$request->input('servicio_id')], 500);
        }
        if($servicio->bandera_compra != 1){
            return response()->json(['error'=>'Flujo inválido (Servicio no seleccionado)'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'TDD/TDC') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante TDD/TDC.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'Saldo') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante Saldo de su monedero.'], 500);
        }
        if ($servicio->estado_pago == 'Aprobado' && $servicio->api_tipo_pago == 'PayPal') {
            return response()->json(['error'=>'Esta cotización ya tiene un pago procesado mediante PayPal.'], 500);
        }

        $cotizacion = \App\Cotizacion::find($servicio->cotizacion_id);
        if (count($cotizacion)==0)
        {
            return response()->json(['error'=>'Cotización no encontrada.'], 500);
        }
        if ($cotizacion->estado == 5) {
            return response()->json(['error'=>'Flujo inválido (Ya se realizó la compra)'], 500);
        }
        if($cotizacion->estado != 4){
            return response()->json(['error'=>'Flujo inválido'], 500);
        }

        $servicio->estado_pago = 'Pendiente';
        $servicio->api_tipo_pago = 'TDD/TDC';
        $servicio->save();

        //para evitar fraude en los montos
        $total = $servicio->total;

        //4% del total
        $comision = ($total * 4)/100;

        $amount = 100;
        $unit_price = (($total+$comision) - 1)*100;
        //$unit_price = $total*100 - 100;
        $quantity = "1";

        //saldo de la cuenta padre
        if($usuario->padre_id){
            $usuario_padre=\App\User::find($usuario->padre_id);

            $usuario_saldo_actual = $usuario_padre->saldo;
        }else{

            $usuario_saldo_actual = $usuario->saldo;
        }

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 1, //compra de guia
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $request->input('total'),
            'saldo' => $usuario_saldo_actual,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Pendiente',
            'api_tipo_pago' => 'TDD/TDC',
            'conekta_id' => null,
            'servicio_id' => $request->input('servicio_id'),
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]); 

        //para los rechazos
        $newOperacionTdc=\App\OperacionTdc::create([
            
            'api' => 1,
            'status' => null,
            'total' => $total,
            'usuario_id' => $usuario->id,
            'servicio_id' => $request->input('servicio_id'),
            'recarga_id' => null,
            'sobrepeso_id' => null,

        ]);

        $name = $request->input('name');
        if ($request->input('name') == '' || $request->input('name') == null) {
            $name = 'User Intenow';
        }

        // Si no tiene conekta_customer_id
        $conekta_customer_id = null;
        $conekta_obj = $this->postCustomerConekta(
            $name,
            $request->input('email'),
            //$request->input('phone'),
            '6678444347',
            $request->input('reference'),
            $request->input('random_key'),
            $request->input('token_id'),
            $this->key_servicios
        );

        $conekta_obj = json_decode($conekta_obj);

        if (property_exists($conekta_obj, 'id')) {

            $conekta_customer_id = $conekta_obj->id;

        }else{
            return response()->json([
                'error'=>'Error al conectar con Conekta.',
                'conekta'=>$conekta_obj
            ], 500);
        }
       
        //Armando la peticion cURL
        $fields = array(
            "line_items" => array(
                array(
                'name' => $request->input('name_order'), 
                'unit_price' => $unit_price,
                'quantity' => $quantity,
                )
            ),
            "shipping_lines" => array(
                array(
                'amount' => $amount, 
                'carrier' => $request->input('carrier'),
                )
            ),
            "currency" => 'MXN',
            "customer_info" => array(
                'customer_id' => $conekta_customer_id,
            ),
            "shipping_contact" => array(
                'address' => array(
                    'street1' => $request->input('street1'), 
                    'postal_code' => $request->input('postal_code'),
                    'country' => 'MX',
                )
            ),
            "metadata" => array(
                'reference' => $request->input('reference'), 
                'more_info' => $request->input('more_info'),
            ),
            "charges" => array(
                array(
                    'payment_method' => array(
                    'type' => 'default', 
                    )
                )
            ),
        );
            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.conekta.io/orders");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/vnd.conekta-v2.0.0+json',
            'Content-Type: application/json; charset=utf-8',
            'Authorization: Basic '.base64_encode($this->key_servicios.":")
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $conekta = json_decode($response);


        if (property_exists($conekta, 'id')) {

            $conekta_id = $conekta->id;

            //Actualizar el servicio con el id de conekta
            $servicio->conekta_id = $conekta_id;
            $servicio->save();

            //Actualizar el movimiento con el id de conekta
            $newMovimiento->conekta_id = $conekta_id;
            $newMovimiento->save();

            //Verificar el status del pago
            $payment_status = null;
            if(property_exists($conekta, 'payment_status')){
                $payment_status = $conekta->payment_status;
            }

            //actualizar el status de la operacion
            $operacion = 0;
            if($payment_status != 'paid'){
                $operacion = 0;
            }else if($payment_status == 'paid'){
                $operacion = 1;

                $servicio->estado_pago = 'Aprobado';
                $servicio->save();

                $newMovimiento->estado_pago = 'Aprobado';
                $newMovimiento->save();
            }

            $newOperacionTdc->status = $operacion;
            $newOperacionTdc->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\OperacionTdc::
                where('usuario_id', $usuario->id)
                ->where('status', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $usuario->id)
                    ->update(['status' => 0]);

                $this->_banear($usuario->id,request()->ip());

                return response()->json([
                    'error'=>'Pago no procesado.',
                    'conekta'=>$conekta
                ], 409);

            }

            return response()->json(['conekta'=>$conekta], 200);

        }else{

            $newOperacionTdc->status = 0;
            $newOperacionTdc->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\OperacionTdc::
                where('usuario_id', $usuario->id)
                ->where('status', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $usuario->id)
                    ->update(['status' => 0]);

                $this->_banear($usuario->id,request()->ip());

            }

            return response()->json([
                'error'=>'Error al conectar con Conekta.',
                'conekta'=>$conekta
            ], 500);
        }

        /*return response()->json(['conekta'=>$conekta], 200);*/

    }


    public function postOrderConektaRecargarSaldo(Request $request)
    {
        if(!$this->_validarIp(request()->ip())){
           // Devolvemos un código 403 Acceso prohibido. 
            return response()->json(['error'=>'Ip inválida. Escríbenos a nuestro WhatsApp.'], 500);
        }

        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->status != 1) {
            return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        }

        //4% del total
        $comision = ($request->input('total') * 4)/100;

        $amount = 100;
        $unit_price = (($request->input('total')+$comision) - 1)*100;
        //$unit_price = $total*100 - 100;
        $quantity = "1";

        //para la facturacion
        $newMovimiento=\App\Movimiento::create([
            
            'tipo' => 2, //recarga
            'facturar' => 0, //no
            'facturado' => 0, //no
            'total' => $request->input('total'),
            'saldo' => $usuario->saldo,
            'usuario_id' => $usuario->id,
            'estado_pago' => 'Pendiente',
            'api_tipo_pago' => 'TDD/TDC',
            'conekta_id' => null,
            'servicio_id' => null,
            'guia_id' => null,
            'sobrepeso_id' => null,

        ]);    

        //para los rechazos
        $newOperacionTdc=\App\OperacionTdc::create([
            
            'api' => 1,
            'status' => null,
            'total' => $request->input('total'),
            'usuario_id' => $usuario->id,
            'servicio_id' => null,
            'recarga_id' => $newMovimiento->id,
            'sobrepeso_id' => null,

        ]);

        $name = $request->input('name');
        if ($request->input('name') == '' || $request->input('name') == null) {
            $name = 'User Intenow';
        }

        // Si no tiene conekta_customer_id
        $conekta_customer_id = null;
        $conekta_obj = $this->postCustomerConekta(
            $name,
            $request->input('email'),
            //$request->input('phone'),
            '6678444347',
            $request->input('reference'),
            $request->input('random_key'),
            $request->input('token_id'),
            $this->key_servicios
        );

        $conekta_obj = json_decode($conekta_obj);

        if (property_exists($conekta_obj, 'id')) {

            $conekta_customer_id = $conekta_obj->id;

        }else{
            return response()->json([
                'error'=>'Error al conectar con Conekta.',
                'conekta'=>$conekta_obj
            ], 500);
        }
       
        //Armando la peticion cURL
        $fields = array(
            "line_items" => array(
                array(
                'name' => $request->input('name_order'), 
                'unit_price' => $unit_price,
                'quantity' => $quantity,
                )
            ),
            "shipping_lines" => array(
                array(
                'amount' => $amount, 
                'carrier' => $request->input('carrier'),
                )
            ),
            "currency" => 'MXN',
            "customer_info" => array(
                'customer_id' => $conekta_customer_id,
            ),
            "shipping_contact" => array(
                'address' => array(
                    'street1' => $request->input('street1'), 
                    'postal_code' => $request->input('postal_code'),
                    'country' => 'MX',
                )
            ),
            "metadata" => array(
                'reference' => $request->input('reference'), 
                'more_info' => $request->input('more_info'),
            ),
            "charges" => array(
                array(
                    'payment_method' => array(
                    'type' => 'default', 
                    )
                )
            ),
        );
            
        $fields = json_encode($fields);
        /* print("\nJSON sent:\n");
        print($fields); */

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.conekta.io/orders");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/vnd.conekta-v2.0.0+json',
            'Content-Type: application/json; charset=utf-8',
            'Authorization: Basic '.base64_encode($this->key_servicios.":")
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        curl_close($ch);

        //print($response); 
        //dd($response);
        $conekta = json_decode($response);


        if (property_exists($conekta, 'id')) {

            $conekta_id = $conekta->id;

            //Actualizar la recarga con el id de conekta
            $newMovimiento->conekta_id = $conekta_id;
            $newMovimiento->save();

            //Verificar el status del pago
            $payment_status = null;
            if(property_exists($conekta, 'payment_status')){
                $payment_status = $conekta->payment_status;
            }

            //actualizar el status de la operacion
            $operacion = 0;
            if($payment_status != 'paid'){
                $operacion = 0;
            }else if($payment_status == 'paid'){
                $operacion = 1;

                //Agregar el saldo al usuario
                $newSaldo = $usuario->saldo + $request->input('total');
                $usuario->saldo = $newSaldo;
                $usuario->save();

                $newMovimiento->saldo = $newSaldo;
                $newMovimiento->estado_pago = 'Aprobado';
                $newMovimiento->save();

                /*Verificar si el usuario tiene sobrepesos
                 para pagarlos automaticamente*/
                $this->verificarSobrepesos($usuario->id);
            }

            $newOperacionTdc->status = $operacion;
            $newOperacionTdc->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\OperacionTdc::
                where('usuario_id', $usuario->id)
                ->where('status', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $usuario->id)
                    ->update(['status' => 0]);

                $this->_banear($usuario->id,request()->ip());

                return response()->json([
                    'error'=>'Pago no procesado.',
                    'conekta'=>$conekta
                ], 409);

            }

            return response()->json(['conekta'=>$conekta], 200);

        }else{

            $newOperacionTdc->status = 0;
            $newOperacionTdc->save();

            //Verificar los rechazos del dia
            $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
            $mes_actual = date("m");
            $anio_actual = date("Y");

            $rechazos = \App\OperacionTdc::
                where('usuario_id', $usuario->id)
                ->where('status', 0)
                ->where(DB::raw('DAY(created_at)'),$dia_actual)
                ->where(DB::raw('MONTH(created_at)'),$mes_actual)
                ->where(DB::raw('YEAR(created_at)'),$anio_actual)
                ->count();

            //bannear cliente ip y dispositivo
            if($rechazos >= 2){
                DB::table('usuarios')
                    ->where('id', $usuario->id)
                    ->update(['status' => 0]);

                $this->_banear($usuario->id,request()->ip());

            }

            return response()->json([
                'error'=>'Error al conectar con Conekta.',
                'conekta'=>$conekta
            ], 500);
        }

        /*return response()->json(['conekta'=>$conekta], 200);*/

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

 
}
