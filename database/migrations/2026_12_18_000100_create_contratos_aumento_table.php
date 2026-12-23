<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateContratosAumentoTable extends Migration
{
    /**
     * Aumentos (ampliaciones) de una línea de contrato: solo suman galonaje y monto.
     * Al registrarse se suman también a contratos_detalle.cantidad / monto,
     * para que el dashboard y los reportes ya usen el total vigente.
     */
    public function up()
    {
        Schema::create('contratos_aumento', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('id_contrato_detalle')->unsigned();
            $table->date('fecha');
            $table->decimal('cantidad', 11, 4)->default(0);
            $table->decimal('monto', 12, 2)->default(0);
            $table->string('descripcion', 300)->nullable();

            $table->foreign('id_contrato_detalle')->references('id')->on('contratos_detalle');
        });
    }

    public function down()
    {
        Schema::dropIfExists('contratos_aumento');
    }
}
