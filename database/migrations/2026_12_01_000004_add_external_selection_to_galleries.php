<?php

/**
 * Galerías de selección:
 * - external_url: las fotos de prueba se ven en un enlace externo (Drive,
 *   Pixieset…) y el cliente escribe en la web los números de sus elegidas
 *   (selection_text). Así no hace falta subir las pruebas al hosting.
 * - photos_purged_at: cuándo se borraron del servidor las fotos de prueba
 *   (7 días después de que el cliente envía su selección; la lista de
 *   elegidas se conserva).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->string('external_url', 500)->default('');
            $table->text('selection_text')->nullable();
            $table->timestamp('photos_purged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropColumn(['external_url', 'selection_text', 'photos_purged_at']);
        });
    }
};
