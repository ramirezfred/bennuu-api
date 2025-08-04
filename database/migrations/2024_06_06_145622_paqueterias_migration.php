<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class PaqueteriasMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('paqueterias', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('usuario_id')->nullable();
            $table->integer('Estafeta')->nullable();
            $table->integer('RedPack')->nullable();
            $table->integer('_99Minutos')->nullable();
            $table->integer('AmPm')->nullable();
            $table->integer('PaqueteExpress')->nullable();
            $table->integer('FedEx')->nullable();
            $table->integer('JTExpress')->nullable();
            $table->integer('DHL')->nullable();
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
        Schema::drop('paqueterias');
    }
}
