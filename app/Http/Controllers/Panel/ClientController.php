<?php

/**
 * Clientes (CRM, SPEC cap. 9 y 36.2): directorio con búsqueda, ficha 360°,
 * alta y edición, y la búsqueda rápida que usa "Nueva cotización".
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ClientForm;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function __construct(private ClientService $clients) {}

    /** Directorio (?q= para buscar). */
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));

        return view('panel.clients.index', ['query' => $query, 'clients' => $this->clients->directory($query)]);
    }

    /** Formulario de ficha nueva. */
    public function create(): View
    {
        return view('panel.clients.form', ['client' => null]);
    }

    /** Crea la ficha y la abre. */
    public function store(ClientForm $form): RedirectResponse
    {
        $client = $this->clients->save(null, $form->payload());

        return redirect()->route('panel.clients.show', $client)->with('success', 'Ficha guardada.');
    }

    /** Ficha 360°. */
    public function show(Client $client): View
    {
        return view('panel.clients.show', $this->clients->detail($client));
    }

    /** Formulario de edición. */
    public function edit(Client $client): View
    {
        return view('panel.clients.form', ['client' => $client]);
    }

    /** Guarda los cambios de la ficha. */
    public function update(ClientForm $form, Client $client): RedirectResponse
    {
        $this->clients->save($client, $form->payload());

        return redirect()->route('panel.clients.show', $client)->with('success', 'Ficha guardada.');
    }

    /** GET /panel/clientes/buscar?q=… → hasta 8 coincidencias (nombre, WhatsApp, DNI o correo). */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        return response()->json($this->clients->search($query, 8)->map(fn ($c) => [
            'id' => $c->id, 'fullName' => $c->full_name, 'phone' => $c->phone, 'email' => $c->email,
        ])->values());
    }
}
