<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ServiciosSandboxMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('servicios_sandbox', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('api')->nullable();
            $table->string('api_proveedor')->nullable();
            $table->string('proveedor')->nullable();
            $table->string('servicio_tipo')->nullable();
            $table->string('servicio_tipo_aux')->nullable();
            $table->float('precio')->nullable();
            $table->float('comision')->nullable();
            $table->float('total')->nullable();
            $table->string('detalle')->nullable();
            $table->text('api_1')->nullable();
            $table->text('api_2')->nullable();
            $table->text('api_3')->nullable();
            $table->integer('cotizacion_id')->nullable();
            $table->integer('usuario_id')->nullable();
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
        Schema::drop('servicios_sandbox');
    }
}
