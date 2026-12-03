<?php

/**
 * Actualidad AK (SPEC cap. 23): el estudio escribe una publicación una sola
 * vez y la web le aplica su diseño, su página, su tarjeta en el listado, sus
 * relacionadas y sus datos para buscadores.
 *
 * - Panel: crear y editar (contenido limpio con Support\RichText), borrador,
 *   publicar ahora o programar, galería de fotos, eliminar; moderar
 *   comentarios.
 * - Web: listado con categorías, búsqueda y páginas; publicación con "Me
 *   gusta", lecturas y comentarios ya revisados.
 *
 * Fotos de la galería como en el portafolio: grande 1920 px (WebP 78) y
 * miniatura 800 px (WebP 72), sin datos ocultos, en
 * public/uploads/actualidad/<publicación>/<foto>.webp y <foto>-sm.webp.
 *
 * Privacidad (cap. 23.5): el "Me gusta" se guarda con una huella anónima del
 * navegador (HMAC de una cookie al azar), y los comentarios con una huella de
 * la IP; nunca la IP ni datos personales.
 */

namespace App\Services;

use App\Domain\News;
use App\Exceptions\RequestRejected;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostPhoto;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NewsService
{
    public const PER_PAGE = 9;

    public const PUBLIC_DIR = 'uploads/actualidad';

    /** Dirección web de una foto de la galería (o de su miniatura). */
    public static function photoUrl(string $postId, string $photoId, bool $thumb = false): string
    {
        return '/'.self::PUBLIC_DIR.'/'.$postId.'/'.$photoId.($thumb ? '-sm' : '').'.webp';
    }

    /** Carpeta de la galería de una publicación. */
    public function dir(string $postId): string
    {
        $base = config('ak.news_dir') ?: public_path(str_replace('/', DIRECTORY_SEPARATOR, self::PUBLIC_DIR));

        return $base.DIRECTORY_SEPARATOR.$postId;
    }

    /** Slug libre para un título ("Cómo elegir tu vestido" → "como-elegir-tu-vestido"). */
    public function slugFor(string $title, ?string $ignoreId = null): string
    {
        $base = substr(Str::slug(Str::ascii($title)) ?: 'publicacion', 0, 120);
        for ($i = 1; ; $i++) {
            $slug = $i === 1 ? $base : "{$base}-{$i}";
            $taken = Post::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
            if (! $taken) {
                return $slug;
            }
        }
    }

    // ───────────────────────── Panel ─────────────────────────

    /**
     * Publicaciones del panel (más recientes primero), con filtro opcional
     * por estado: borrador, programada o publicada.
     *
     * @return Collection<int, Post>
     */
    public function list(?string $status = null): Collection
    {
        $query = Post::query()->with('photos')->withCount(['comments as pending_count' => fn ($q) => $q->where('status', 'pendiente')]);
        match ($status) {
            'borrador' => $query->whereNull('published_at'),
            'programada' => $query->where('published_at', '>', now()),
            'publicada' => $query->published(),
            default => null,
        };

        // Borradores y programadas arriba (lo que falta terminar), luego lo publicado.
        return $query->orderByRaw('CASE WHEN published_at IS NULL THEN 0 WHEN published_at > ? THEN 1 ELSE 2 END', [now()])
            ->orderByDesc('published_at')->orderByDesc('updated_at')->get();
    }

    /**
     * Crea o actualiza una publicación.
     *
     * `publish`: "draft" (borrador), "now" (publicar; si ya estaba publicada
     * conserva su fecha) o "schedule" (con `publishAt`, fecha futura).
     *
     * @param  array<string, mixed>  $input  datos ya validados (PostForm::payload)
     */
    public function save(?Post $post, array $input, User $user): Post
    {
        $publishedAt = match ($input['publish']) {
            'draft' => null,
            'schedule' => Carbon::parse($input['publishAt']),
            default => $post?->published_at && $post->published_at->lte(now()) ? $post->published_at : now(),
        };
        $data = [
            'title' => $input['title'],
            'category' => $input['category'],
            'excerpt' => $input['excerpt'],
            'body' => RichText::clean($input['body']),
            'cover' => $input['cover'] ?: null,
            'cover_alt' => $input['coverAlt'],
            'video_url' => $input['videoUrl'],
            'service_id' => $input['serviceId'],
            'featured' => $input['featured'],
            'allow_comments' => $input['allowComments'],
            'published_at' => $publishedAt,
            'seo_title' => $input['seoTitle'],
            'seo_description' => $input['seoDescription'],
            'author_name' => $input['authorName'] ?: $user->name,
        ];
        if ($post) {
            // La dirección se puede corregir mientras es borrador; publicada ya no cambia
            // (se rompería el enlace compartido), salvo que el estudio la cambie a mano.
            if (! empty($input['slug']) && $input['slug'] !== $post->slug) {
                $data['slug'] = $this->slugFor($input['slug'], $post->id);
            }
            $post->update($data);

            return $post;
        }

        return Post::query()->create($data + [
            'slug' => $this->slugFor(! empty($input['slug']) ? $input['slug'] : $input['title']),
            'author_id' => $user->id,
        ]);
    }

    /** Elimina una publicación con su galería, Me gusta y comentarios. */
    public function delete(Post $post): void
    {
        $dir = $this->dir($post->id);
        $post->delete();
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    /**
     * Sube una foto a la galería (al final).
     *
     * @throws RequestRejected
     */
    public function upload(Post $post, UploadedFile $file): PostPhoto
    {
        if ($file->getSize() > PortfolioService::MAX_UPLOAD_MB * 1024 * 1024) {
            throw new RequestRejected('FILE_TOO_LARGE', 413, 'La foto pesa más de '.PortfolioService::MAX_UPLOAD_MB.' MB.');
        }

        return $this->store($post, (string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
    }

    /**
     * Guarda una foto (bytes de cualquier formato admitido) en la galería.
     *
     * @throws RequestRejected
     */
    public function store(Post $post, string $bytes, string $originalName): PostPhoto
    {
        $full = MediaService::toWebp($bytes, PortfolioService::FULL_SIDE, PortfolioService::FULL_QUALITY);
        $thumb = MediaService::toWebp($bytes, PortfolioService::THUMB_SIDE, PortfolioService::THUMB_QUALITY);
        $id = (string) Str::uuid();
        $dir = $this->dir($post->id);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir.DIRECTORY_SEPARATOR.$id.'.webp', $full['data']);
        file_put_contents($dir.DIRECTORY_SEPARATOR.$id.'-sm.webp', $thumb['data']);

        try {
            return PostPhoto::query()->create([
                'id' => $id,
                'post_id' => $post->id,
                'original_name' => mb_substr($originalName, 0, 200) ?: 'foto',
                'width' => $full['width'],
                'height' => $full['height'],
                'size_bytes' => strlen($full['data']),
                'sort_order' => ((int) PostPhoto::query()->where('post_id', $post->id)->max('sort_order')) + 1,
            ]);
        } catch (\Throwable $e) {
            $this->unlinkFiles($post->id, $id);
            throw $e;
        }
    }

    /** Mueve una foto un lugar antes (-1) o después (+1). */
    public function move(PostPhoto $photo, int $direction): void
    {
        DB::transaction(function () use ($photo, $direction) {
            $photos = PostPhoto::query()->where('post_id', $photo->post_id)
                ->orderBy('sort_order')->orderBy('created_at')->lockForUpdate()->get()->values();
            $from = $photos->search(fn ($p) => $p->id === $photo->id);
            $to = $from + $direction;
            if ($from === false || $to < 0 || $to >= $photos->count()) {
                return;
            }
            $ordered = $photos->all();
            [$ordered[$from], $ordered[$to]] = [$ordered[$to], $ordered[$from]];
            foreach ($ordered as $i => $p) {
                $p->update(['sort_order' => $i + 1]);
            }
        });
    }

    /** Quita una foto de la galería (y sus archivos). */
    public function deletePhoto(PostPhoto $photo): void
    {
        $photo->delete();
        $this->unlinkFiles($photo->post_id, $photo->id);
    }

    // ───────────────────────── Comentarios (panel) ─────────────────────────

    /**
     * Comentarios para moderar, del más reciente al más antiguo.
     *
     * @return Collection<int, PostComment>
     */
    public function comments(string $status = 'pendiente'): Collection
    {
        return PostComment::query()->with('post:id,title,slug,published_at')->where('status', $status)
            ->orderByDesc('created_at')->limit(200)->get();
    }

    /** Cuántos comentarios esperan revisión (para el menú del panel). */
    public function pendingCount(): int
    {
        return PostComment::query()->where('status', 'pendiente')->count();
    }

    /** Publica u oculta un comentario y actualiza el contador de la publicación. */
    public function moderate(PostComment $comment, string $status): void
    {
        DB::transaction(function () use ($comment, $status) {
            $comment->update(['status' => $status, 'reviewed_at' => now()]);
            $this->recountComments($comment->post_id);
        });
    }

    /** Borra un comentario. */
    public function deleteComment(PostComment $comment): void
    {
        DB::transaction(function () use ($comment) {
            $comment->delete();
            $this->recountComments($comment->post_id);
        });
    }

    // ───────────────────────── Web ─────────────────────────

    /**
     * Listado público: publicadas, más recientes primero, con filtro por
     * categoría y búsqueda en título, extracto y contenido.
     */
    public function feed(?string $category, ?string $search, ?string $exceptId = null): LengthAwarePaginator
    {
        return $this->publishedQuery()
            ->when($category, fn (Builder $q) => $q->where('category', $category))
            ->when($search, function (Builder $q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('body', 'like', $like));
            })
            ->when($exceptId, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->orderByDesc('published_at')
            ->paginate(self::PER_PAGE)->withQueryString();
    }

    /** La publicación grande del inicio del listado: la destacada más reciente, o la última. */
    public function lead(): ?Post
    {
        return $this->publishedQuery()->orderByDesc('featured')->orderByDesc('published_at')->first();
    }

    /**
     * Últimas publicaciones (bloque del inicio).
     *
     * @return Collection<int, Post>
     */
    public function latest(int $limit = 3): Collection
    {
        return $this->publishedQuery()->orderByDesc('published_at')->limit($limit)->get();
    }

    /**
     * Categorías que tienen publicaciones, con su cantidad (en el orden editorial).
     *
     * @return array<string, array{label: string, count: int}>
     */
    public function categoriesInUse(): array
    {
        $counts = Post::query()->published()->selectRaw('category, COUNT(*) as n')->groupBy('category')->pluck('n', 'category');
        $out = [];
        foreach (News::CATEGORIES as $key => $label) {
            if (($counts[$key] ?? 0) > 0) {
                $out[$key] = ['label' => $label, 'count' => (int) $counts[$key]];
            }
        }

        return $out;
    }

    /** Publicación visible por su dirección (null si no existe o aún no se publica). */
    public function findPublished(string $slug): ?Post
    {
        return $this->publishedQuery()->with('service')->where('slug', $slug)->first();
    }

    /**
     * "Sigue leyendo": primero de la misma categoría, luego las más recientes.
     *
     * @return Collection<int, Post>
     */
    public function related(Post $post, int $limit = 3): Collection
    {
        return $this->publishedQuery()->whereKeyNot($post->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$post->category])
            ->orderByDesc('published_at')->limit($limit)->get();
    }

    /**
     * Comentarios publicados de una publicación (los más antiguos primero, como una conversación).
     *
     * @return Collection<int, PostComment>
     */
    public function approvedComments(Post $post): Collection
    {
        return $post->comments()->where('status', 'aprobado')->orderBy('created_at')->get();
    }

    /** Suma una lectura (sin tocar la fecha de edición). */
    public function addView(Post $post): void
    {
        DB::table('posts')->where('id', $post->id)->increment('views_count');
    }

    /** Huella anónima de un lector a partir de su cookie al azar. */
    public static function readerHash(string $cookie): string
    {
        return hash_hmac('sha256', 'lector|'.$cookie, (string) config('app.key'));
    }

    /** Huella de una IP (para frenar abusos sin guardar la IP). */
    public static function ipHash(?string $ip): string
    {
        return hash_hmac('sha256', 'ip|'.$ip, (string) config('app.key'));
    }

    /** ¿Este lector ya dio Me gusta? */
    public function hasLiked(Post $post, ?string $reader): bool
    {
        return $reader !== null && DB::table('post_likes')->where('post_id', $post->id)->where('reader', $reader)->exists();
    }

    /**
     * Da o quita el Me gusta del lector.
     *
     * @return array{liked: bool, count: int}
     */
    public function toggleLike(Post $post, string $reader): array
    {
        return DB::transaction(function () use ($post, $reader) {
            $deleted = DB::table('post_likes')->where('post_id', $post->id)->where('reader', $reader)->delete();
            if (! $deleted) {
                try {
                    DB::table('post_likes')->insert(['post_id' => $post->id, 'reader' => $reader, 'created_at' => now()]);
                } catch (UniqueConstraintViolationException) {
                    // Doble clic simultáneo: el primero ya lo registró.
                }
            }
            $count = DB::table('post_likes')->where('post_id', $post->id)->count();
            DB::table('posts')->where('id', $post->id)->update(['likes_count' => $count]);

            return ['liked' => ! $deleted, 'count' => $count];
        });
    }

    /**
     * Guarda un comentario "por revisar".
     *
     * @throws RequestRejected 422 si falta algo o tiene demasiados enlaces
     */
    public function addComment(Post $post, string $name, string $body, ?string $reader, ?string $ip): PostComment
    {
        if (! $post->allow_comments) {
            throw new RequestRejected('COMMENTS_CLOSED', 403, 'Esta publicación no recibe comentarios.');
        }
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $body = trim(preg_replace("/(\R\s*){3,}/u", "\n\n", str_replace("\r\n", "\n", $body)));
        if ($problem = News::commentProblem($name, $body)) {
            $field = str_contains($problem, 'nombre') ? 'name' : 'body';
            throw new RequestRejected('VALIDATION_ERROR', 422, $problem, [$field => $problem]);
        }

        return PostComment::query()->create([
            'post_id' => $post->id,
            'name' => mb_substr($name, 0, 80),
            'body' => mb_substr($body, 0, 1000),
            'status' => 'pendiente',
            'reader' => $reader,
            'ip_hash' => self::ipHash($ip),
        ]);
    }

    // ───────────────────────── Interno ─────────────────────────

    private function publishedQuery(): Builder
    {
        return Post::query()->with('photos')->published();
    }

    private function recountComments(string $postId): void
    {
        $n = PostComment::query()->where('post_id', $postId)->where('status', 'aprobado')->count();
        DB::table('posts')->where('id', $postId)->update(['comments_count' => $n]);
    }

    private function unlinkFiles(string $postId, string $photoId): void
    {
        $dir = $this->dir($postId);
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'.webp');
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'-sm.webp');
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'-og.jpg');
    }
}
