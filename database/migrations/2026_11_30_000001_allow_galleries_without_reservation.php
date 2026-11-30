<?php

/**
 * Galerías sin reserva: el estudio también crea galerías para clientes que
 * contrataron en persona o por WhatsApp (sin reserva en el sistema). La
 * reserva pasa a ser opcional; el cliente (ficha) identifica a quién es.
 * Compatible con MySQL 5.7 (MODIFY de la columna, la clave foránea se mantiene).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->uuid('reservation_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->uuid('reservation_id')->nullable(false)->change();
        });
    }
};
