<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class GuiasSandboxMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('guias_sandbox', function (Blueprint $table) {
            $table->increments('id');
            $table->string('guia')->nullable();
            $table->integer('estado')->nullable();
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
            $table->integer('usuario_id')->nullable();
            $table->integer('remitente_id')->nullable();
            $table->integer('destino_id')->nullable();
            $table->integer('paquete_id')->nullable();
            $table->text('pdf')->nullable();
            $table->integer('purchase_id_me')->nullable();
            $table->string('purchase_status_me')->nullable();
            $table->string('estado_pago')->nullable();
            $table->string('api_tipo_pago')->nullable();
            $table->string('conekta_id')->nullable();
            $table->integer('bandera_reembolso')->nullable();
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
        Schema::drop('guias_sandbox');
    }
}
