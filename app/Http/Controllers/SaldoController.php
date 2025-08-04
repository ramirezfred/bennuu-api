<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Http\Traits\UtilitiesTrait;

class SaldoController extends Controller
{
    use UtilitiesTrait;

    public function getSaldos(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $saldos = \App\Saldo::
            orderBy('id', 'desc')
            ->with(['api' => function ($query) {
                $query->select('id','api','api_proveedor');
            }])
            ->get();

        return response()->json([
            'saldos'=>$saldos
        ], 200);
    }
}
