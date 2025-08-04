<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

class UploadImagenController extends Controller
{

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (!$request->hasFile('imagen')) {
            return response()->json(['error'=>'Img no detectada.'], 422);
        }else if(!$request->input('carpeta')){
            return response()->json(['error'=>'Especifique un directorio de destino.'], 422);
        }else if(!$request->input('url_imagen')){
            return response()->json(['error'=>'Especifique una URL base para la imagen.'], 422);
        } 

        $hoy = date("m.d.y.H.i.s");

        $destinationPath = public_path().'/images_uploads/'.$request->input('carpeta').'/';
        //$destinationPath = public_path().'/../../images_uploads/'.$request->input('carpeta').'/';
        $fileName = $hoy.'.png';
        $request->file('imagen')->move($destinationPath,$fileName);

        $imagen = $request->input('url_imagen').$request->input('carpeta').'/'.$fileName;

        return response()->json(['message'=>'Imagen cargada con éxito.',
             'imagen'=>$imagen], 200);
    }

    public function storeArchivo(Request $request)
    {
        if (!$request->hasFile('archivo')) {
            return response()->json(['error'=>'Archivo no detectado.'], 422);
        }else if(!$request->input('carpeta')){
            return response()->json(['error'=>'Especifique un directorio de destino.'], 422);
        }else if(!$request->input('url_archivo')){
            return response()->json(['error'=>'Especifique una URL base para el archivo.'], 422);
        } 

        $hoy = date("m.d.y.H.i.s");

        $destinationPath = public_path().'/archivos_uploads/'.$request->input('carpeta').'/';
        //$destinationPath = public_path().'/../../images_uploads/'.$request->input('carpeta').'/';
        $fileName = $hoy.'.pdf';
        $request->file('archivo')->move($destinationPath,$fileName);

        $archivo = $request->input('url_archivo').$request->input('carpeta').'/'.$fileName;

        return response()->json(['message'=>'Archivo cargado con éxito.',
             'archivo'=>$archivo], 200);
    }


}
