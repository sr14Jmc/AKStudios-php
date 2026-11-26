<?php

/**
 * Catálogo comercial (SPEC cap. 7):
 * - categories: servicios de la web ("bodas", "quince"…), con id legible.
 * - packages: paquetes con precio en céntimos, duración, plazo de entrega,
 *   lista de entregables y % de adelanto.
 * - extras: adicionales del cotizador (con o sin cantidad).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('name');
            $table->text('summary');
            $table->string('tone')->default('');
            $table->string('image', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('category_id', 64)->index();
            $table->foreign('category_id')->references('id')->on('categories');
            $table->string('name');
            $table->integer('price_cents');
            $table->integer('regular_price_cents')->nullable();
            $table->string('currency', 3)->default('PEN');
            $table->string('duration');
            $table->string('delivery');
            // Lista de textos. MySQL 5.7 no admite valor por defecto en JSON: el modelo pone [].
            $table->json('deliverables');
            $table->integer('deposit_percent')->default(50);
            $table->string('badge')->nullable();
            $table->string('image', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('extras', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('name');
            $table->integer('unit_price_cents');
            $table->string('unit');
            $table->boolean('allows_quantity')->default(false);
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extras');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('categories');
    }
};
