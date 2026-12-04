<?php

/**
 * Plazo de selección de las galerías:
 * - selection_deadline: hasta cuándo puede elegir el cliente (3 días desde
 *   que se abre la galería; el estudio puede dar 3 días más).
 * - expired_at: cuándo se cerró sola por plazo vencido sin selección.
 * Las galerías que ya estaban abiertas reciben 3 días desde ahora.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->timestamp('selection_deadline')->nullable();
            $table->timestamp('expired_at')->nullable();
        });
        DB::table('galleries')->where('status', 'abierta')->update(['selection_deadline' => now()->addDays(3)]);
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropColumn(['selection_deadline', 'expired_at']);
        });
    }
};
