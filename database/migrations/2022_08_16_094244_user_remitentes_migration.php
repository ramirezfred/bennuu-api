<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UserRemitentesMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_remitentes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('cp')->nullable();
            $table->string('alias')->nullable();
            $table->string('calle')->nullable();
            $table->string('colonia')->nullable();
            $table->string('referencia')->nullable();
            $table->string('num_interior')->nullable();
            $table->string('num_exterior')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('estado')->nullable();
            $table->string('empresa')->nullable();
            $table->string('nombre')->nullable();
            $table->string('apellido')->nullable();
            $table->string('email')->nullable();
            $table->string('telefono')->nullable();
            $table->string('rfc')->nullable();
            //$table->integer('cotizacion_id')->nullable();
            $table->integer('usuario_id')->nullable();
            //$table->integer('address_from_me')->nullable();
            //$table->integer('address_to_me')->nullable();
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
        Schema::drop('user_remitentes');
    }
}
