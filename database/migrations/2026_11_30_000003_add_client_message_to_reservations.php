<?php

/**
 * Mi Espacio AK: mensaje que el estudio escribe para el cliente y que él ve
 * en su espacio privado ("Tu sesión está confirmada. Nos vemos pronto.").
 * Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->text('client_message')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropColumn('client_message');
        });
    }
};
