<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PaquetesPrepagadosMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('paquetes_prepagados', function (Blueprint $table) {
            $table->increments('id');
            $table->string('alias')->nullable();
            $table->string('tipo')->nullable();
            $table->integer('alto')->nullable();
            $table->integer('ancho')->nullable();
            $table->integer('largo')->nullable();
            $table->integer('peso')->nullable();
            $table->integer('peso_masa')->nullable();
            $table->integer('peso_vol')->nullable();
            $table->string('descripcion')->nullable();
            $table->integer('cantidad')->nullable();
            $table->float('valor_mercancia')->nullable();
            $table->string('claveProdServ')->nullable();
            $table->string('descripcion_producto')->nullable();
            $table->string('clave_unidad')->nullable();
            $table->string('nombre_unidad')->nullable();
            $table->integer('api')->nullable();
            $table->string('api_proveedor')->nullable();
            $table->string('proveedor')->nullable();
            $table->string('servicio_tipo')->nullable();
            $table->string('servicio_tipo_aux')->nullable();
            $table->float('precio')->nullable();
            $table->integer('flag_eliminado')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('paquetes_prepagados');
    }
}
