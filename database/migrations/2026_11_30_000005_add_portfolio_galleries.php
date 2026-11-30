<?php

/**
 * Portafolio con galería pública (como las "sesiones" del WordPress): cada
 * trabajo tiene su página /portafolio/<slug> con su historia y varias fotos.
 * - portfolio_items: slug (dirección) e historia.
 * - portfolio_photos: fotos del trabajo en dos tamaños (miniatura para la
 *   cuadrícula y grande para el visor), en public/uploads/portfolio/<trabajo>/.
 * A los trabajos existentes se les pone su slug a partir del título.
 * Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->unique()->after('title');
            $table->text('story')->nullable()->after('category');
        });

        Schema::create('portfolio_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('portfolio_item_id')->constrained('portfolio_items')->cascadeOnDelete();
            $table->string('original_name');
            $table->integer('width');
            $table->integer('height');
            $table->integer('size_bytes');
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['portfolio_item_id', 'sort_order']);
        });

        $used = [];
        foreach (DB::table('portfolio_items')->orderBy('created_at')->get(['id', 'title']) as $item) {
            $base = substr(Str::slug(Str::ascii($item->title)) ?: 'trabajo', 0, 100);
            $slug = $base;
            for ($i = 2; in_array($slug, $used, true); $i++) {
                $slug = "{$base}-{$i}";
            }
            $used[] = $slug;
            DB::table('portfolio_items')->where('id', $item->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_photos');
        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'story']);
        });
    }
};
