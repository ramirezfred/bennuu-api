<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RecargasMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('recargas', function (Blueprint $table) {
            $table->increments('id');

            $table->float('total')->nullable();
            $table->integer('usuario_id')->nullable();
            $table->string('estado_pago')->nullable();
            $table->string('api_tipo_pago')->nullable();
            $table->string('conekta_id')->nullable();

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
        Schema::drop('recargas');
    }
}
