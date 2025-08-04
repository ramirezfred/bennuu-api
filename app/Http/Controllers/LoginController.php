<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Hash;
use App\Http\Requests;
use App\User;
//use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Http\Controllers\Controller;

class LoginController extends Controller
{
    public function getToken(Request $request)
    {
        
        $user = User::first();

        $token = JWTAuth::fromUser($user);

        return response()
            ->json([
                'token' => $token,
                'user' => $user
            ]);
    }

    public function getUser(Request $request)
    {
        
        $user = JWTAuth::parseToken()->authenticate();

        return response()
            ->json([
                'user' => $user
            ]);
    }
 
    public function loginWeb(Request $request)
    {
        $credentials = $request->only('email', 'password');
        $token = null;
        $user = null;

        try {

            $user = User::where('email', $request->input('email'))
                ->whereNull('flag_eliminado')
                ->first();
            if (empty($user)) {
                return response()->json(['error' => 'Email inválido.'], 401);
            }

            //solo clientes y admin
            if ($user->tipo_usuario != 2 && $user->tipo_usuario != 1) {
                return response()->json(['error' => 'Credenciales inválidas.'], 401);
            }  

            if ($user->flag_eliminado != null) {
                return response()->json(['error' => 'Usuario no autorizado.'], 401);
            }

            //user con ban
            // if ($user->status != 1 ) {
            //     return response()->json(['error' => 'Usuario inhabilitado. Háblanos a nuetro WhatsApp.'], 500);
            // }   
            
            if ($user->tipo_usuario == 2 && $user->status != 1 ) {
                return response()->json(['error' => 'Usuario no aprobado.'], 500);
            }   

            

            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json(['error' => 'Password inválido.'], 401);
            }

            $user = JWTAuth::toUser($token); 

            //$user->id = null;        

        } catch (JWTException $ex) {
            return response()->json(['error' => 'could_not_create_token'], 500);
        }

        $nombre_empresa = null;
        $nombre_subuser = null;
        if($user->padre_id){
            $padre = \App\User::where("id", $user->padre_id)->first();

            if($padre){
                if($padre->nombre != null && $padre->nombre != ''){
                    $nombre_empresa = $padre->nombre;
                }
            }

            if($user->nombre != null && $user->nombre != ''){
                $nombre_subuser = $user->nombre;
            }
        }else{
            if($user->nombre != null && $user->nombre != ''){
                $nombre_empresa = $user->nombre;
            }
        }
        
        $user->nombre_empresa = $nombre_empresa; 
        $user->nombre_subuser = $nombre_subuser; 

        return response()
            ->json([
                'token' => $token,
                'user' => $user
            ]);
    }

}
