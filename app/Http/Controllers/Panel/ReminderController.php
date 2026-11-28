<?php

/**
 * Recordatorios del día: lista con filtro por tipo (?tipo=…) y marcar como
 * atendido ("Hecho", "Mañana" o enviado por WhatsApp).
 */

namespace App\Http\Controllers\Panel;

use App\Domain\Reminders;
use App\Http\Controllers\Controller;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function __construct(private ReminderService $reminders) {}

    /** Recordatorios pendientes de hoy. */
    public function index(Request $request): View
    {
        $kind = (string) $request->query('tipo', '');

        return view('panel.reminders.index', [
            'data' => $this->reminders->pending(),
            'kind' => array_key_exists($kind, Reminders::KIND_LABELS) ? $kind : null,
        ]);
    }

    /**
     * Lo oculta unos días (o hasta mañana). Al enviarlo por WhatsApp se llama
     * en segundo plano (JSON) mientras se abre WhatsApp.
     */
    public function dismiss(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:128'],
            'sent' => ['nullable', 'boolean'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);
        $until = $this->reminders->dismiss($data['key'], (bool) ($data['sent'] ?? false), isset($data['days']) ? (int) $data['days'] : null, $request->user());

        return $request->expectsJson()
            ? response()->json(['until' => $until])
            : back()->with('success', 'Listo. Si sigue pendiente, volverá a aparecer.');
    }
}
