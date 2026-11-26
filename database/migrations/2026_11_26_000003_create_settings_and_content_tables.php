<?php

/**
 * Ajustes, calendario y contenido editable:
 * - studio_settings: ajustes por clave ("site", "availability", "contract",
 *   "pages"…) en JSON; lo que falte se completa con los valores iniciales.
 * - calendar_blocks: días completos bloqueados.
 * - reminder_dismissals: recordatorios atendidos hasta una fecha.
 * - promotions, testimonials, portfolio_items: contenido de la web.
 * - media_assets: biblioteca de fotos (el archivo vive en disco, no en la base).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->json('value');
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('calendar_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->date('date')->unique();
            $table->string('reason')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('reminder_dismissals', function (Blueprint $table) {
            $table->string('key', 128)->primary();
            $table->date('until');
            $table->boolean('sent')->default(false);
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('description');
            $table->string('status', 16)->default('borrador');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('dates_confirmed')->default(false);
            $table->integer('price_cents')->nullable();
            $table->integer('regular_price_cents')->nullable();
            $table->string('cta_label');
            $table->string('cta_href', 300);
            $table->string('image', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('event');
            $table->text('quote');
            $table->string('image', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('category');
            $table->string('image', 500);
            $table->string('shape', 8)->default('square');
            $table->boolean('on_home')->default(true);
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('file_name', 64)->unique();
            $table->string('original_name');
            $table->string('mime_type', 64);
            $table->integer('size_bytes');
            $table->integer('width');
            $table->integer('height');
            $table->string('alt')->default('');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['media_assets', 'portfolio_items', 'testimonials', 'promotions', 'reminder_dismissals', 'calendar_blocks', 'studio_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
