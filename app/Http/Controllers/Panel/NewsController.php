<?php

/**
 * Panel → Actualidad: publicaciones del estudio (lista por estado, crear,
 * editar, vista previa, galería y eliminar) y moderación de comentarios.
 * La lógica vive en NewsService.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\News;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PostForm;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostPhoto;
use App\Services\NewsService;
use App\Support\Ui;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(private NewsService $news) {}

    /** Lista de publicaciones (?estado=borrador|programada|publicada). */
    public function index(Request $request): View
    {
        $status = in_array($request->query('estado'), array_keys(News::STATUS_LABELS), true) ? $request->query('estado') : null;

        return view('panel.news.index', [
            'posts' => $this->news->list($status),
            'status' => $status,
            'pending' => $this->news->pendingCount(),
        ]);
    }

    /** Formulario de una publicación nueva o existente. */
    public function form(?Post $post = null): View
    {
        return view('panel.news.form', [
            'post' => $post,
            'photos' => $post ? $post->photos : collect(),
            'services' => Category::query()->where('active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    /** Guarda; una nueva pasa a su edición para subir la galería. */
    public function save(PostForm $form, ?Post $post = null): RedirectResponse
    {
        $saved = $this->news->save($post, $form->payload(), $form->user());
        $message = match ($saved->status()) {
            'publicada' => $post && $post->isPublished() ? 'Cambios guardados.' : '¡Publicada! Ya se ve en la web.',
            'programada' => 'Programada: se publicará sola el '.Ui::dateTime($saved->published_at).'.',
            default => 'Borrador guardado. Nadie lo ve hasta que lo publiques.',
        };

        return redirect()->route('panel.news.edit', $saved)->with('success', $message);
    }

    /** Vista previa con el diseño de la web (también de borradores y programadas). */
    public function preview(Post $post): View
    {
        return view('web.news.show', [
            'post' => $post->load('photos', 'service'),
            'related' => $this->news->related($post),
            'comments' => $this->news->approvedComments($post),
            'liked' => false,
            'preview' => true,
        ]);
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->news->delete($post);

        return redirect()->route('panel.news')->with('success', 'Publicación eliminada.');
    }

    /** Sube una foto a la galería (una por pedido; el panel manda varias seguidas). */
    public function uploadPhoto(Request $request, Post $post): JsonResponse
    {
        $request->validate(['file' => ['required', 'file']], ['file.*' => 'Elige una foto.']);
        $photo = $this->news->upload($post, $request->file('file'));

        return response()->json(['id' => $photo->id, 'url' => $photo->thumbUrl()], 201);
    }

    public function movePhoto(Request $request, Post $post, PostPhoto $photo): RedirectResponse
    {
        abort_unless($photo->post_id === $post->id, 404);
        $this->news->move($photo, $request->integer('dir') < 0 ? -1 : 1);

        return redirect()->to(route('panel.news.edit', $post).'#galeria');
    }

    public function deletePhoto(Post $post, PostPhoto $photo): RedirectResponse
    {
        abort_unless($photo->post_id === $post->id, 404);
        $this->news->deletePhoto($photo);

        return redirect()->to(route('panel.news.edit', $post).'#galeria')->with('success', 'Foto quitada.');
    }

    /** Comentarios por estado (?estado=pendiente|aprobado|oculto). */
    public function comments(Request $request): View
    {
        $status = in_array($request->query('estado'), array_keys(News::COMMENT_LABELS), true) ? $request->query('estado') : 'pendiente';
        $counts = PostComment::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('panel.news.comments', [
            'comments' => $this->news->comments($status),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    /** Publica u oculta un comentario. */
    public function moderate(Request $request, PostComment $comment): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:aprobado,oculto']])['status'];
        $this->news->moderate($comment, $status);

        return back()->with('success', $status === 'aprobado' ? 'Comentario publicado.' : 'Comentario oculto.');
    }

    public function destroyComment(PostComment $comment): RedirectResponse
    {
        $this->news->deleteComment($comment);

        return back()->with('success', 'Comentario borrado.');
    }
}
