<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use DB;

use App\Http\Traits\UtilitiesTrait;

date_default_timezone_set('America/Mexico_City');

class DashboardController extends Controller
{
    use UtilitiesTrait;

    /*Retorna los contadores del dia actual*/
    public function contadores(Request $request)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
        $mes_actual = date("m");
        $anio_actual = date("Y");


        $guias = \App\Guia::
            where('usuario_id',$usuario->id)
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            ->where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->count();

        $sobrepesos = \App\Sobrepeso::
            where('usuario_id',$usuario->id)
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            ->where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->count();

        $guias_total = \App\Guia::
            where('usuario_id',$usuario->id)
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            ->where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->sum('total');

        $sobrepesos_total = \App\Sobrepeso::
            where('usuario_id',$usuario->id)
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            ->where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->sum('total');

        $costo_total = $guias_total + $sobrepesos_total;

        $padre = null;
        //Cargar el padre
        if($usuario->padre_id){
            $padre = \App\User::find($usuario->padre_id);
        }else{
            $padre = $usuario;
        }

        return response()->json([
            'saldo'=>$padre->saldo,
            'guias'=>$guias,
            'sobrepesos'=>$sobrepesos,
            'costo_total'=>$costo_total
        ], 200);

    }

    /*Retorna las guias
    agrupadas por dia
    filtrados por fecha*/
    public function filterGuias(Request $request, \App\Guia $guia)
    {
        $resp = $this->_autenticarClienteCrud($request);
        if ($resp['status'] == 200) {
            $usuario = $resp['user'];
        }else{
           return response()->json(['error'=>$resp['error']], $resp['status']); 
        }

        //set_time_limit(300);

        $guia = $guia->newQuery();

        // if ($request->has('dia')) {
        //     if ($request->input('dia') != 'null' && $request->input('dia') != null && $request->input('dia') != '') {

        //         $guia->where(DB::raw('DAY(created_at)'),$request->input('dia'));
        //     }
        // }

        if ($request->has('mes')) {
            if ($request->input('mes') != 'null' && $request->input('mes') != null && $request->input('mes') != '') {

                $guia->where(DB::raw('MONTH(created_at)'),$request->input('mes'));
            }
        }

        if ($request->has('anio')) {
            if ($request->input('anio') != 'null' && $request->input('anio') != null && $request->input('anio') != '') {

                $guia->where(DB::raw('YEAR(created_at)'),$request->input('anio'));
            }
        }

        $guia->where('usuario_id', $usuario->id);

        $guias = $guia->select('id', 'created_at')
            ->get();

        if (count($guias) == 0) {
            return response()->json(['guias'=>[]], 200);
        }

        $diasDelMes = [
            0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0
        ];

        for ($i=0; $i < count($guias) ; $i++) { 
            $fecha=$guias[$i]->created_at;
            $dia = date("d", strtotime($fecha));

            if ($dia == 1) {
                $diasDelMes[0] = $diasDelMes[0] + 1;
            }else if ($dia == 2) {
                $diasDelMes[1] = $diasDelMes[1] + 1;
            }else if ($dia == 3) {
                $diasDelMes[2] = $diasDelMes[2] + 1;
            }else if ($dia == 4) {
                $diasDelMes[3] = $diasDelMes[3] + 1;
            }else if ($dia == 5) {
                $diasDelMes[4] = $diasDelMes[4] + 1;
            }else if ($dia == 6) {
                $diasDelMes[5] = $diasDelMes[5] + 1;
            }else if ($dia == 7) {
                $diasDelMes[6] = $diasDelMes[6] + 1;
            }else if ($dia == 8) {
                $diasDelMes[7] = $diasDelMes[7] + 1;
            }else if ($dia == 9) {
                $diasDelMes[8] = $diasDelMes[8] + 1;
            }else if ($dia == 10) {
                $diasDelMes[9] = $diasDelMes[9] + 1;
            }else if ($dia == 11) {
                $diasDelMes[10] = $diasDelMes[10] + 1;
            }else if ($dia == 12) {
                $diasDelMes[11] = $diasDelMes[11] + 1;
            }else if ($dia == 13) {
                $diasDelMes[12] = $diasDelMes[12] + 1;
            }else if ($dia == 14) {
                $diasDelMes[13] = $diasDelMes[13] + 1;
            }else if ($dia == 15) {
                $diasDelMes[14] = $diasDelMes[14] + 1;
            }else if ($dia == 16) {
                $diasDelMes[15] = $diasDelMes[15] + 1;
            }else if ($dia == 17) {
                $diasDelMes[16] = $diasDelMes[16] + 1;
            }else if ($dia == 18) {
                $diasDelMes[17] = $diasDelMes[17] + 1;
            }else if ($dia == 19) {
                $diasDelMes[18] = $diasDelMes[18] + 1;
            }else if ($dia == 20) {
                $diasDelMes[19] = $diasDelMes[19] + 1;
            }else if ($dia == 21) {
                $diasDelMes[20] = $diasDelMes[20] + 1;
            }else if ($dia == 22) {
                $diasDelMes[21] = $diasDelMes[21] + 1;
            }else if ($dia == 23) {
                $diasDelMes[22] = $diasDelMes[22] + 1;
            }else if ($dia == 24) {
                $diasDelMes[23] = $diasDelMes[23] + 1;
            }else if ($dia == 25) {
                $diasDelMes[24] = $diasDelMes[24] + 1;
            }else if ($dia == 26) {
                $diasDelMes[25] = $diasDelMes[25] + 1;
            }else if ($dia == 27) {
                $diasDelMes[26] = $diasDelMes[26] + 1;
            }else if ($dia == 28) {
                $diasDelMes[27] = $diasDelMes[27] + 1;
            }else if ($dia == 29) {
                $diasDelMes[28] = $diasDelMes[28] + 1;
            }else if ($dia == 30) {
                $diasDelMes[29] = $diasDelMes[29] + 1;
            }else if ($dia == 31) {
                $diasDelMes[30] = $diasDelMes[30] + 1;
            }
        }

        $aux = [];
        for ($i=0; $i < count($diasDelMes) ; $i++) { 
            $data = (object) array( 'dia' => $i+1, 'count_guias' => $diasDelMes[$i]);
            array_push($aux, $data);
        }

        return response()->json(['guias'=>$aux], 200);
    }

    /*Retorna los contadores del dia actual*/
    public function contadoresAdmin(Request $request)
    {
        
        $dia_actual = date("d"); //j  Día del mes sin ceros iniciales 1 a 31
                                //d Día del mes, 2 dígitos con ceros iniciales  01 a 31
        $mes_actual = date("m");
        $anio_actual = date("Y");


        $guias = \App\Guia::
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->count();

        $sobrepesos = \App\Sobrepeso::
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->count();

        $guias_total = \App\Guia::
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->sum('total');

        $sobrepesos_total = \App\Sobrepeso::
            //->where(DB::raw('DAY(created_at)'),$dia_actual)
            where(DB::raw('MONTH(created_at)'),$mes_actual)
            ->where(DB::raw('YEAR(created_at)'),$anio_actual)
            ->sum('total');

        $saldo = \App\User::
            where('tipo_usuario', 2)
            ->sum('saldo');

        $costo_total = $guias_total + $sobrepesos_total;

        return response()->json([
            'saldo'=>$saldo,
            'guias'=>$guias,
            'sobrepesos'=>$sobrepesos,
            'costo_total'=>$costo_total
        ], 200);

    }

    /*Retorna las guias
    agrupadas por dia
    filtrados por fecha*/
    public function filterGuiasAdmin(Request $request, \App\Guia $guia)
    {
        
        //set_time_limit(300);

        $guia = $guia->newQuery();

        // if ($request->has('dia')) {
        //     if ($request->input('dia') != 'null' && $request->input('dia') != null && $request->input('dia') != '') {

        //         $guia->where(DB::raw('DAY(created_at)'),$request->input('dia'));
        //     }
        // }

        if ($request->has('mes')) {
            if ($request->input('mes') != 'null' && $request->input('mes') != null && $request->input('mes') != '') {

                $guia->where(DB::raw('MONTH(created_at)'),$request->input('mes'));
            }
        }

        if ($request->has('anio')) {
            if ($request->input('anio') != 'null' && $request->input('anio') != null && $request->input('anio') != '') {

                $guia->where(DB::raw('YEAR(created_at)'),$request->input('anio'));
            }
        }

        //$guia->where('usuario_id', $usuario->id);

        $guias = $guia->select('id', 'created_at')
            ->get();

        if (count($guias) == 0) {
            return response()->json(['guias'=>[]], 200);
        }

        $diasDelMes = [
            0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0
        ];

        for ($i=0; $i < count($guias) ; $i++) { 
            $fecha=$guias[$i]->created_at;
            $dia = date("d", strtotime($fecha));

            if ($dia == 1) {
                $diasDelMes[0] = $diasDelMes[0] + 1;
            }else if ($dia == 2) {
                $diasDelMes[1] = $diasDelMes[1] + 1;
            }else if ($dia == 3) {
                $diasDelMes[2] = $diasDelMes[2] + 1;
            }else if ($dia == 4) {
                $diasDelMes[3] = $diasDelMes[3] + 1;
            }else if ($dia == 5) {
                $diasDelMes[4] = $diasDelMes[4] + 1;
            }else if ($dia == 6) {
                $diasDelMes[5] = $diasDelMes[5] + 1;
            }else if ($dia == 7) {
                $diasDelMes[6] = $diasDelMes[6] + 1;
            }else if ($dia == 8) {
                $diasDelMes[7] = $diasDelMes[7] + 1;
            }else if ($dia == 9) {
                $diasDelMes[8] = $diasDelMes[8] + 1;
            }else if ($dia == 10) {
                $diasDelMes[9] = $diasDelMes[9] + 1;
            }else if ($dia == 11) {
                $diasDelMes[10] = $diasDelMes[10] + 1;
            }else if ($dia == 12) {
                $diasDelMes[11] = $diasDelMes[11] + 1;
            }else if ($dia == 13) {
                $diasDelMes[12] = $diasDelMes[12] + 1;
            }else if ($dia == 14) {
                $diasDelMes[13] = $diasDelMes[13] + 1;
            }else if ($dia == 15) {
                $diasDelMes[14] = $diasDelMes[14] + 1;
            }else if ($dia == 16) {
                $diasDelMes[15] = $diasDelMes[15] + 1;
            }else if ($dia == 17) {
                $diasDelMes[16] = $diasDelMes[16] + 1;
            }else if ($dia == 18) {
                $diasDelMes[17] = $diasDelMes[17] + 1;
            }else if ($dia == 19) {
                $diasDelMes[18] = $diasDelMes[18] + 1;
            }else if ($dia == 20) {
                $diasDelMes[19] = $diasDelMes[19] + 1;
            }else if ($dia == 21) {
                $diasDelMes[20] = $diasDelMes[20] + 1;
            }else if ($dia == 22) {
                $diasDelMes[21] = $diasDelMes[21] + 1;
            }else if ($dia == 23) {
                $diasDelMes[22] = $diasDelMes[22] + 1;
            }else if ($dia == 24) {
                $diasDelMes[23] = $diasDelMes[23] + 1;
            }else if ($dia == 25) {
                $diasDelMes[24] = $diasDelMes[24] + 1;
            }else if ($dia == 26) {
                $diasDelMes[25] = $diasDelMes[25] + 1;
            }else if ($dia == 27) {
                $diasDelMes[26] = $diasDelMes[26] + 1;
            }else if ($dia == 28) {
                $diasDelMes[27] = $diasDelMes[27] + 1;
            }else if ($dia == 29) {
                $diasDelMes[28] = $diasDelMes[28] + 1;
            }else if ($dia == 30) {
                $diasDelMes[29] = $diasDelMes[29] + 1;
            }else if ($dia == 31) {
                $diasDelMes[30] = $diasDelMes[30] + 1;
            }
        }

        $aux = [];
        for ($i=0; $i < count($diasDelMes) ; $i++) { 
            $data = (object) array( 'dia' => $i+1, 'count_guias' => $diasDelMes[$i]);
            array_push($aux, $data);
        }

        return response()->json(['guias'=>$aux], 200);
    }
  
}
