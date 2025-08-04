<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class OperacionesTdcMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('operaciones_tdc', function (Blueprint $table) {
            $table->increments('id');

            $table->integer('api')->nullable();
            $table->integer('status')->nullable();//0=rechazada 1=aprobada
            $table->float('total')->nullable();
            $table->integer('usuario_id')->nullable();
            $table->integer('servicio_id')->nullable();
            $table->integer('recarga_id')->nullable();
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
        Schema::drop('operaciones_tdc');
    }
}
