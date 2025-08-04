<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UserPaquetesMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_paquetes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('tipo')->nullable();
            $table->integer('alto')->nullable();
            $table->integer('ancho')->nullable();
            $table->integer('largo')->nullable();
            $table->integer('peso')->nullable();
            $table->string('descripcion')->nullable();
            $table->integer('cantidad')->nullable();
            $table->float('valor_mercancia')->nullable();
            $table->string('claveProdServ')->nullable();
            $table->string('descripcion_producto')->nullable();
            $table->string('clave_unidad')->nullable();
            $table->string('nombre_unidad')->nullable();
            //$table->integer('cotizacion_id')->nullable();
            $table->integer('usuario_id')->nullable();
            $table->integer('eliminado')->nullable();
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
        Schema::drop('user_paquetes');
    }
}
