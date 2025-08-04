<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class SobrepesosMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sobrepesos', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('estado')->nullable();
            $table->integer('guia_id')->nullable();
            $table->integer('usuario_id')->nullable();
            $table->float('total')->nullable();
            $table->string('observaciones')->nullable();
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
        Schema::drop('sobrepesos');
    }
}
