<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Validator;
use DB;
use DateTime;

use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Exception;

use App\Http\Traits\UtilitiesTrait;

class TokenController extends Controller
{
    use UtilitiesTrait;

    public function storeToken(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->status != 1) {
            return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        }

        if (!$token = JWTAuth::fromUser($usuario)) {
            return response()->json(['error' => 'could_not_create_token'], 401);
        }

        $auxUser = JWTAuth::toUser($token);

        DB::table('tokens')
            ->where('usuario_id', $usuario->id)
            ->delete();

        $token_bd = new \App\Token;
        $token_bd->usuario_id = $usuario->id;
        $token_bd->token = $token;
        $token_bd->save();

        return response()->json([
            'message'=>'Token generado.',
            'token'=>$token,
        ], 200);

    }

    public function getToken(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        if ($usuario->status != 1) {
            return response()->json(['error'=>'Usuario inhabilitado. Escríbenos a nuestro WhatsApp.'], 500);
        }

        $token_bd = \App\Token::where("usuario_id", $usuario->id)->first();

        $token = '';
        if ($token_bd) {
            $token = $token_bd->token;
        }

        return response()->json([
            'token'=>$token,
        ], 200);

    }

}

