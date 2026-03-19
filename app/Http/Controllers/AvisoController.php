<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Aviso;
use Validator;

use Carbon\Carbon;

use App\Http\Traits\UtilitiesTrait;

class AvisoController extends Controller
{
    use UtilitiesTrait;

    /**
     * Listar todos los avisos
     */
    public function index(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        try {
            $avisos = Aviso::orderBy('fecha_desde', 'desc')->get();
            return response()->json([
                'avisos'=>$avisos,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener los avisos',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear nuevo aviso
     */
    public function store(Request $request)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $validator = Validator::make($request->all(), [
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date',
            'titulo' => 'required|string|max:255',
            'mensaje' => 'string',
            'imagen' => 'string',
            'icono' => 'required|string',
            'activo' => 'boolean'
        ], [
            'fecha_desde.required' => 'La fecha desde es requerida',
            'fecha_hasta.required' => 'La fecha hasta es requerida',
            // 'fecha_hasta.after_or_equal' => 'La fecha hasta debe ser igual o posterior a la fecha desde',
            'titulo.required' => 'El título es requerido',
            'titulo.max' => 'El título no puede exceder 255 caracteres',
            'icono.required' => 'El icono es requerido'
        ]);

        $validator->after(function ($validator) use ($request) {
            if (strtotime($request->fecha_hasta) < strtotime($request->fecha_desde)) {
                $validator->errors()->add('fecha_hasta', 'La fecha hasta debe ser igual o posterior a la fecha desde.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validación fallida: ' . $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $aviso = Aviso::create($request->all());
            return response()->json([
                'message' => 'Aviso creado correctamente',
                'aviso'=>$aviso,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al crear el aviso',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener un aviso específico
     */
    public function show($id)
    {
        try {
            $aviso = Aviso::find($id);
            
            if (!$aviso) {
                return response()->json([
                    'error' => 'Aviso no encontrado'
                ], 404);
            }
            
            return response()->json([
                'aviso'=>$aviso,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener el aviso',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar aviso
     */
    public function update(Request $request, $id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $validator = Validator::make($request->all(), [
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date',
            'titulo' => 'required|string|max:255',
            'mensaje' => 'string',
            'imagen' => 'string',
            'icono' => 'required|string',
            'activo' => 'boolean'
        ], [
            'fecha_desde.required' => 'La fecha desde es requerida',
            'fecha_hasta.required' => 'La fecha hasta es requerida',
            // 'fecha_hasta.after_or_equal' => 'La fecha hasta debe ser igual o posterior a la fecha desde',
            'titulo.required' => 'El título es requerido',
            'titulo.max' => 'El título no puede exceder 255 caracteres',
            'icono.required' => 'El icono es requerido'
        ]);

        $validator->after(function ($validator) use ($request) {
            if (strtotime($request->fecha_hasta) < strtotime($request->fecha_desde)) {
                $validator->errors()->add('fecha_hasta', 'La fecha hasta debe ser igual o posterior a la fecha desde.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validación fallida: ' . $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $aviso = Aviso::find($id);
            
            if (!$aviso) {
                return response()->json([
                    'error' => 'Aviso no encontrado'
                ], 404);
            }
            
            $aviso->update($request->all());
            return response()->json([
                'message' => 'Aviso actualizado correctamente',
                'aviso'=>$aviso,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al actualizar el aviso',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar aviso
     */
    public function destroy(Request $request, $id)
    {
        $resp = $this->_autenticarAdminCrud($request);
        if ($resp['status'] == 200) {
            $admin = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        try {
            $aviso = Aviso::find($id);
            
            if (!$aviso) {
                return response()->json([
                    'error' => 'Aviso no encontrado'
                ], 404);
            }
            
            $aviso->delete();
            
            return response()->json([
                'message' => 'Aviso eliminado correctamente'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al eliminar el aviso',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener avisos vigentes para clientes
     */
    public function vigentes()
    {
        try {
            $avisos = Aviso::vigentes()
                           ->orderBy('fecha_desde', 'desc')
                           ->get();
            
            return response()->json([
                'avisos'=>$avisos,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener los avisos vigentes',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function storeArchivo(Request $request)
    {
        if (!$request->hasFile('archivo')) {
            return response()->json(['error'=>'Archivo no detectado.'], 422);
        }

        $file = $request->file('archivo');

        // 1. Obtener la extensión original (jpg, png, etc.)
        $extension = $file->getClientOriginalExtension();

        // 2. Construir el nombre con la extensión dinámica
        $fileName = 'imagen_' . uniqid() . '.' . $extension;
        
        $destinationPath = public_path().'/images_uploads/avisos/';
        $file->move($destinationPath, $fileName);

        $url = asset('images_uploads/avisos/' . $fileName);
        
        return response()->json([
            'message'=>'Archivo cargado.',
            'url'=>$url,
            'fileName'=>$fileName,
        ], 200);
    }

}
