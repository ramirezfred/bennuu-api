<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

class CartaPorteController extends Controller
{
    public function catalogoProductos(Request $request)
    {
        $termino = $request->input('termino');

        $productos = \App\CatalogoProducto::
            where("c_claveprodserv", "like", '%'.$termino.'%')
            ->orWhere("descripcion", "like", '%'.$termino.'%')
            ->orWhere("palabras_similares", "like", '%'.$termino.'%')
            ->get();

        return response()->json(['productos'=>$productos], 200);
    }

    public function catalogoMedidas(Request $request)
    {
        $termino = $request->input('termino');

        $medidas = \App\CatalogoMedida::
            where("clave", "like", '%'.$termino.'%')
            ->orWhere("nombre", "like", '%'.$termino.'%')
            ->get();

        return response()->json(['medidas'=>$medidas], 200);
    }

}
