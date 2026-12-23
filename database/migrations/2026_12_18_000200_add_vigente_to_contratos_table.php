<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVigenteToContratosTable extends Migration
{
    /**
     * Marca el contrato contra el que se verifican las nuevas facturas
     * (solo uno a la vez; se elige en la vista de Contratos).
     */
    public function up()
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->boolean('vigente')->default(false)->after('empresa');
        });
    }

    public function down()
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn('vigente');
        });
    }
}
