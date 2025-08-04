<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PaqueteriaServiciosMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('paqueteria_servicios', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre_transportista')->nullable(); // Ej: DHL, FedEx
            $table->string('tipo_servicio')->nullable();        // Ej: estandar, express
            $table->string('nombre_mostrar')->nullable();       // Ej: DHL Día siguiente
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
        Schema::drop('paqueteria_servicios');
    }
}
