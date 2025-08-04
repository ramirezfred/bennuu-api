<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UsuariosMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('nombre')->nullable();
            $table->string('telefono')->nullable();
            $table->string('imagen')->nullable();
            $table->integer('tipo_usuario')->nullable(); //1=admin 2=cliente
            $table->string('codigo_verificacion')->nullable();
            $table->integer('validado')->nullable(); //0=no validado 1=validado
            $table->integer('status')->nullable(); //0=OFF 1=ON 
            $table->float('saldo')->nullable();
            $table->string('codigo_ususario')->nullable();
            $table->integer('count_sms')->nullable();
            $table->string('curp')->nullable();
            $table->integer('eliminado')->nullable(); //0=no 1=si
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
        Schema::drop('usuarios');
    }
}
