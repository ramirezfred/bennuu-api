<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\UtilitiesTrait;

class CurpController extends Controller
{
    use UtilitiesTrait;

    public function store(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $curp = \App\Curp::
            where('usuario_id', $usuario->id)
            ->get();

        if (count($curp) > 0) {
            return response()->json([
                'message'=>'Curp agreado.',
            ], 200);
        }

        $newCurp=\App\Curp::create([
                
            'usuario_id' => $usuario->id,
            'curp' => $request->input('curp'), 
            'nombre' => $request->input('nombre'), 
            'apellido1' => $request->input('apellido1'),
            'apellido2' => $request->input('apellido2'),
            'dia' => $request->input('dia'),
            'mes' => $request->input('mes'),
            'anio' => $request->input('anio'),
            'sexo' => $request->input('sexo'),
            'estado' => $request->input('estado'),

        ]);

        return response()->json([
            'message'=>'Curp agreado...',
        ], 200);
    }

    public function show(Request $request, $usuario_id)
    {

        $curp = \App\Curp::
            where('usuario_id', $usuario_id)
            ->get();

        if (count($curp) == 0) {
            return response()->json([
                'message'=>'Usuario sin CURP.',
                'curp'=>null
            ], 200);
        }else{
            return response()->json([
                'message'=>'CRUP de usuario.',
                'curp'=>$curp[0]
            ], 200);
        }
    }

}
