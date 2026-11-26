<?php

/**
 * Contratos y galerías privadas:
 * - contracts: uno por reserva; `data` guarda todo lo que dice el contrato
 *   congelado; al aceptarse se guarda su huella SHA-256 (SPEC cap. 14).
 * - galleries: galería privada de una reserva con enlace secreto (`token`) y
 *   clave de 6 dígitos (`pin`) (SPEC cap. 16-18).
 * - gallery_photos: fotos de prueba (con marca de agua) o finales.
 * - gallery_picks: fotos que eligió el cliente.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->foreignUuid('reservation_id')->unique()->constrained('reservation_requests')->cascadeOnDelete();
            $table->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('status', 16)->default('borrador');
            $table->integer('version')->default(1);
            $table->json('data');
            $table->timestamp('accepted_at')->nullable();
            $table->text('accepted_note')->nullable();
            $table->string('data_hash', 64)->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('galleries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reservation_id')->index()->constrained('reservation_requests')->cascadeOnDelete();
            $table->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('title');
            $table->string('token', 64)->unique();
            $table->string('pin', 6);
            $table->string('status', 16)->default('borrador');
            $table->integer('selection_limit')->default(0);
            $table->text('instructions');
            $table->string('delivery_url', 500)->default('');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gallery_id')->constrained('galleries')->cascadeOnDelete();
            $table->string('kind', 8)->default('prueba');
            $table->string('original_name');
            $table->integer('width');
            $table->integer('height');
            $table->integer('size_bytes');
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['gallery_id', 'kind', 'sort_order']);
        });

        Schema::create('gallery_picks', function (Blueprint $table) {
            $table->foreignUuid('gallery_id')->constrained('galleries')->cascadeOnDelete();
            $table->foreignUuid('photo_id')->constrained('gallery_photos')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['gallery_id', 'photo_id']);
        });
    }

    public function down(): void
    {
        foreach (['gallery_picks', 'gallery_photos', 'galleries', 'contracts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
