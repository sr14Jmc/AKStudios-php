<?php

/**
 * Biblioteca de fotos: pantalla, subida (una por pedido, en JSON para que el
 * panel muestre el avance), lista para el selector de fotos y eliminación.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Services\MediaService;
use App\Support\Img;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private MediaService $media) {}

    /** Pantalla de la biblioteca. */
    public function index(): View
    {
        return view('panel.media.index', ['assets' => $this->media->list()]);
    }

    /** Lista para el selector de fotos de los formularios. */
    public function list(): JsonResponse
    {
        return response()->json($this->media->list()->map(fn (MediaAsset $m) => self::toArray($m))->values());
    }

    /** Sube una foto (JSON: { id, url, … } o { message } con el error). */
    public function store(Request $request): JsonResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'max:'.(MediaService::MAX_UPLOAD_MB * 1024)], 'alt' => ['nullable', 'string', 'max:200']],
            ['file.required' => 'Elige una foto.', 'file.max' => 'La foto pesa más de '.MediaService::MAX_UPLOAD_MB.' MB.', 'file.*' => 'No se pudo recibir la foto.'],
        );
        $asset = $this->media->upload($request->file('file'), (string) $request->input('alt', ''), $request->user()->id);

        return response()->json(self::toArray($asset), 201);
    }

    /** Elimina una foto que no esté en uso. */
    public function destroy(MediaAsset $asset): RedirectResponse
    {
        $this->media->delete($asset);

        return back()->with('success', 'Foto eliminada.');
    }

    /** @return array<string, mixed> */
    private static function toArray(MediaAsset $m): array
    {
        return [
            'id' => $m->id, 'url' => MediaService::url($m->file_name), 'thumb' => Img::src(MediaService::url($m->file_name), 400), 'originalName' => $m->original_name,
            'sizeBytes' => $m->size_bytes, 'width' => $m->width, 'height' => $m->height, 'alt' => $m->alt,
        ];
    }
}
