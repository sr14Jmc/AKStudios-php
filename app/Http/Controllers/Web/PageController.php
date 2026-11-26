<?php

/**
 * Páginas de contenido de la web pública: inicio, servicios, portafolio,
 * nuestra historia, paquetes y contacto. Solo eligen la vista y le pasan
 * los textos; los bloques leen el contenido con WebContentService.
 */

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\WebContentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Nombre de cada página para la pestaña del navegador. */
    private const TITLES = [
        'servicios' => 'Servicios',
        'portafolio' => 'Portafolio',
        'historia' => 'Nuestra historia',
        'paquetes' => 'Paquetes',
        'contacto' => 'Contacto',
    ];

    public function __construct(private WebContentService $content) {}

    /** Inicio: secciones en el orden de Panel → Textos de la web. */
    public function home(): View
    {
        return view('web.pages.home', ['pages' => $this->content->pages()]);
    }

    /** Página interna con su encabezado y sus bloques. */
    public function inner(Request $request, string $page): View
    {
        $texts = $this->content->page($page);

        return view($page === 'contacto' ? 'web.pages.contact' : 'web.pages.inner', [
            'page' => $page,
            'texts' => $texts,
            'pages' => $this->content->pages(),
            'title' => self::TITLES[$page],
            'description' => $texts['seo'],
            'initialCategory' => $request->query('categoria'),
        ]);
    }
}
