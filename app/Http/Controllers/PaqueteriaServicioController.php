<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

class PaqueteriaServicioController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $servicios = \App\PaqueteriaServicio::orderBy('api_proveedor')
            ->orderBy('nombre_transportista')
            ->orderBy('tipo_servicio') // opcional, por claridad
            ->get();

        return response()->json([
            'success' => true,
            'data' => $servicios
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'api' => 'required|numeric',
            'api_proveedor' => 'required|string|max:255',
            'nombre_transportista' => 'required|string|max:255',
            'tipo_servicio' => 'required|in:estandar,express',
            'nombre_mostrar' => 'string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error en la validación de datos.',
                'error' => 'Error en la validación de datos.',
                'errors' => $validator->errors()
            ], 422);
        }

        $servicio = \App\PaqueteriaServicio::updateOrCreate(
            [
                'api' => $request->input('api'),
                'api_proveedor' => $request->input('api_proveedor'),
                'nombre_transportista' => $request->input('nombre_transportista'),
                'tipo_servicio' => $request->input('tipo_servicio'),
            ],
            [
                'nombre_mostrar' => $request->input('nombre_mostrar'),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $servicio,
            'message' => 'Servicio guardado correctamente.',
        ]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $servicio = \App\PaqueteriaServicio::where('nombre_transportista', 'DHL')
            ->where('tipo_servicio', 'express')
            ->first();

        $nombreMostrar = $servicio ? $servicio->nombre_mostrar : 'DHL Express';
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
