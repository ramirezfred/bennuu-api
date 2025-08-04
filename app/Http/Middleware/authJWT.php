<?php

namespace App\Http\Middleware;

use Closure;
use JWTAuth;
use Exception;

class authJWT
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        try {
            if (! $user = JWTAuth::parseToken()->authenticate()) {
                return response()->json(['user_not_found'], 404);
            }

            //$user = JWTAuth::toUser($request->input('token'));
        } catch (Exception $e) {
            if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenInvalidException){
                return response()->json(['error'=>'Token Inválido'], $e->getStatusCode());
            }else if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenExpiredException){
                return response()->json(['error'=>'Token Expirado'], $e->getStatusCode());
                //return $next($request);
            }else if ($e instanceof \Tymon\JWTAuth\Exceptions\JWTException){
                return response()->json(['error'=>'Token Ausente'], $e->getStatusCode());
            }else{
                return response()->json(['error'=>'Something is wrong']);
            }
        }

        return $next($request);
    }

}
