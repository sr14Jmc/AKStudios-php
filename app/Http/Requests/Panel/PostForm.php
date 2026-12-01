<?php

/**
 * Publicación de Actualidad AK (Panel → Actualidad). Un borrador puede
 * guardarse solo con título; para publicar o programar hace falta el
 * contenido. El video debe ser de YouTube o Vimeo y la fecha programada,
 * futura. El contenido con formato se limpia en NewsService (RichText).
 */

namespace App\Http\Requests\Panel;

use App\Domain\News;
use Closure;
use Illuminate\Support\Carbon;

class PostForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'category' => ['required', 'in:'.implode(',', array_keys(News::CATEGORIES))],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required_unless:publish,draft', 'nullable', 'string', 'max:200000', function (string $a, mixed $v, Closure $fail) {
                if ($this->input('publish') !== 'draft' && News::plainText((string) $v) === '') {
                    $fail('Escribe el contenido antes de publicar');
                }
            }],
            'cover' => $this->image(),
            'coverAlt' => ['nullable', 'string', 'max:200'],
            'videoUrl' => ['nullable', 'string', 'max:300', function (string $a, mixed $v, Closure $fail) {
                if (is_string($v) && trim($v) !== '' && News::videoEmbed($v) === null) {
                    $fail('Pega el enlace de un video de YouTube o Vimeo');
                }
            }],
            'serviceId' => ['nullable', 'string', 'exists:categories,id'],
            'publish' => ['required', 'in:draft,now,schedule'],
            'publishAt' => ['nullable', 'required_if:publish,schedule', 'date', function (string $a, mixed $v, Closure $fail) {
                if ($this->input('publish') === 'schedule' && is_string($v) && strtotime($v) !== false && Carbon::parse($v)->lte(now())) {
                    $fail('Elige una fecha y hora futuras');
                }
            }],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'seoTitle' => ['nullable', 'string', 'max:70'],
            'seoDescription' => ['nullable', 'string', 'max:160'],
            'authorName' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.*' => 'Escribe un título (3 a 160 caracteres)',
            'category.*' => 'Elige una categoría',
            'excerpt.max' => 'Máximo 300 caracteres',
            'body.required_unless' => 'Escribe el contenido antes de publicar',
            'body.max' => 'El contenido es demasiado largo',
            'coverAlt.max' => 'Máximo 200 caracteres',
            'videoUrl.max' => 'Pega el enlace de un video de YouTube o Vimeo',
            'serviceId.*' => 'Elige un servicio de la lista',
            'publish.*' => 'Elige cómo publicar',
            'publishAt.required_if' => 'Elige la fecha y hora de publicación',
            'publishAt.date' => 'Elige una fecha y hora válidas',
            'slug.*' => 'Solo minúsculas, números y guiones (p. ej. mi-primera-boda)',
            'seoTitle.max' => 'Máximo 70 caracteres (Google corta el resto)',
            'seoDescription.max' => 'Máximo 160 caracteres (Google corta el resto)',
            'authorName.max' => 'Máximo 120 caracteres',
        ];
    }

    /** @return array<string, mixed> Datos para NewsService::save. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'title' => trim($v['title']),
            'category' => $v['category'],
            'excerpt' => $this->text($v['excerpt'] ?? null),
            'body' => (string) ($v['body'] ?? ''),
            'cover' => trim((string) ($v['cover'] ?? '')),
            'coverAlt' => $this->text($v['coverAlt'] ?? null),
            'videoUrl' => $this->text($v['videoUrl'] ?? null),
            'serviceId' => ($v['serviceId'] ?? null) ?: null,
            'featured' => $this->boolean('featured'),
            'allowComments' => $this->boolean('allowComments'),
            'publish' => $v['publish'],
            'publishAt' => $v['publishAt'] ?? null,
            'slug' => $this->text($v['slug'] ?? null),
            'seoTitle' => $this->text($v['seoTitle'] ?? null),
            'seoDescription' => $this->text($v['seoDescription'] ?? null),
            'authorName' => $this->text($v['authorName'] ?? null),
        ];
    }
}
