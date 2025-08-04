<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class MovimientosMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->increments('id');

            $table->integer('tipo')->nullable();
            $table->integer('facturado')->nullable();
            $table->float('total')->nullable();
            $table->float('saldo')->nullable();
            $table->integer('usuario_id')->nullable();
            $table->string('estado_pago')->nullable();
            $table->string('api_tipo_pago')->nullable();
            $table->string('conekta_id')->nullable();
            $table->integer('servicio_id')->nullable();
            $table->integer('guia_id')->nullable();
            $table->integer('sobrepeso_id')->nullable();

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
        Schema::drop('movimientos');
    }
}
