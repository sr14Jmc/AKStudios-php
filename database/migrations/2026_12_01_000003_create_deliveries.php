<?php

/**
 * Entregas por Cloudflare R2 (videos y archivos grandes): los archivos viven
 * en R2, en la carpeta con el código de la reserva; aquí solo se guarda
 * cuándo se publicó la entrega en Mi Espacio AK y cada descarga.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dateTime('delivery_published_at')->nullable();
        });

        Schema::create('delivery_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('reservation_id')->index()->constrained('reservation_requests')->cascadeOnDelete();
            $table->string('object_key', 512);
            $table->string('by', 8); // cliente | equipo
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_downloads');
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropColumn('delivery_published_at');
        });
    }
};
