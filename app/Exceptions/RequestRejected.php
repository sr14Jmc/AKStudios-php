<?php

/**
 * Solicitud rechazada por una regla del negocio (fecha sin cupos, paquete
 * que ya no existe, reserva no encontrada…). Se responde como JSON con el
 * mismo formato que los errores de validación, para que el formulario marque
 * el campo:
 *   { "status": "invalid", "message": "…", "fields": { "eventDate": "…" } }
 *
 * Equivale a `ApiError` de la versión React.
 */

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RequestRejected extends Exception
{
    /**
     * @param  string  $code  identificador corto (DATE_TOO_SOON, CAPACITY_UNAVAILABLE…)
     * @param  int  $status  código HTTP de la respuesta
     * @param  array<string, string>  $fields  mensaje corto por campo
     */
    public function __construct(
        public readonly string $errorCode,
        public readonly int $status,
        string $message,
        public readonly array $fields = [],
    ) {
        parent::__construct($message);
    }

    /**
     * Laravel llama a este método para convertir la excepción en respuesta:
     * JSON para los formularios de la web; en el panel (formularios
     * clásicos) vuelve a la pantalla anterior con el aviso y los campos marcados.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return back()->withInput($request->except(['password', 'currentPassword', 'newPassword', 'confirm']))
                ->withErrors($this->fields)
                ->with('error', $this->getMessage());
        }

        return response()->json([
            'status' => 'invalid',
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'fields' => (object) $this->fields,
        ], $this->status);
    }
}
