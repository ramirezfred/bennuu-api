<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

use App\Http\Requests;

use DB;


trait ConfigGuiasTrait
{
           
    public static function _calculoComision($peso, $precio)
    {
        $comision = 0;
        $peso = intval($peso);
        $precio = intval($precio);

        if ($peso >= 1 && $peso <= 2) {
            $comision = 7; //pesos
        }else if ($peso >= 3) {
            //20% del precio
            $comision = floor(($precio * 20)/100);
        }

        return $comision;
    }

    public static function _calculoPesoCotizar($alto, $ancho, $largo, $peso)
    {
        $peso_masa = intval($peso);
        $peso_volumetrico = 0;
        $peso_cotizar = 0;

        $peso_volumetrico = (intval($largo) * intval($ancho) * intval($alto)) / 5000;
        $peso_volumetrico = ceil($peso_volumetrico);

        if ($peso_masa >= $peso_volumetrico) {
            $peso_cotizar = $peso_masa;
        }else{
            $peso_cotizar = $peso_volumetrico;
        }

        return $peso_cotizar;
    }

    

}
