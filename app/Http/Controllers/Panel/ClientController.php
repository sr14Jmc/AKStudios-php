<?php

/**
 * Clientes en el panel. Por ahora la búsqueda que usa "Nueva cotización";
 * el directorio y las fichas se agregan en la siguiente parte.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    /** GET /panel/clientes/buscar?q=… → hasta 8 coincidencias (nombre, WhatsApp, DNI o correo). */
    public function search(Request $request, ClientService $clients): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        return response()->json($clients->search($query, 8)->map(fn ($c) => [
            'id' => $c->id, 'fullName' => $c->full_name, 'phone' => $c->phone, 'email' => $c->email,
        ])->values());
    }
}
