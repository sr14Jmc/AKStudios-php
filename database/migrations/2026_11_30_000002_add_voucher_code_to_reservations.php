<?php

/**
 * Canje de vale: al reservar, el cliente puede elegir "Canjear vale" en vez
 * de un paquete y escribir el código de su vale. Se guarda aparte para que
 * el estudio lo verifique al confirmar la reserva. Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->string('voucher_code', 40)->nullable()->after('package_name');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropColumn('voucher_code');
        });
    }
};
