<?php

/**
 * Actualidad AK (SPEC cap. 23): publicaciones del estudio con su galería,
 * "Me gusta" y comentarios moderados.
 *
 * - posts: título, dirección (slug), categoría, extracto, contenido (HTML ya
 *   limpio), portada, video, servicio para el botón de reservar, destacada,
 *   comentarios permitidos, fecha de publicación (null = borrador; futura =
 *   programada), SEO, autor y contadores (lecturas, Me gusta, comentarios).
 * - post_photos: galería (miniatura + grande, como el portafolio).
 * - post_likes: un "Me gusta" por publicación y lector. El lector es una
 *   huella anónima (HMAC de una cookie al azar): no se guarda IP ni datos.
 * - post_comments: nombre y texto; se publican después de que el estudio los
 *   revisa. Guardan una huella de la IP (no la IP) para frenar abusos.
 * Compatible con MySQL 5.7 (índices de texto ≤ 191).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 191)->unique();
            $table->string('title', 160);
            $table->string('category', 32)->index();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->string('cover')->nullable();
            $table->string('cover_alt', 200)->nullable();
            $table->string('video_url', 300)->nullable();
            $table->string('service_id', 64)->nullable();
            $table->foreign('service_id')->references('id')->on('categories')->nullOnDelete();
            $table->boolean('featured')->default(false);
            $table->boolean('allow_comments')->default(true);
            $table->dateTime('published_at')->nullable()->index();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120)->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->timestamps();
        });

        Schema::create('post_photos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('original_name', 200);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('size_bytes');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->index(['post_id', 'sort_order']);
        });

        Schema::create('post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('post_id')->constrained('posts')->cascadeOnDelete();
            $table->char('reader', 64);
            $table->timestamp('created_at')->nullable();
            $table->unique(['post_id', 'reader']);
        });

        Schema::create('post_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('body');
            $table->string('status', 16)->default('pendiente')->index();
            $table->char('reader', 64)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['post_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_comments');
        Schema::dropIfExists('post_likes');
        Schema::dropIfExists('post_photos');
        Schema::dropIfExists('posts');
    }
};
