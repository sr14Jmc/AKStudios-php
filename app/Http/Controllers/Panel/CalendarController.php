<?php

/**
 * Calendario del panel (SPEC cap. 11, 22 y 36.3): reservas por día, cupos,
 * bloqueo de días y configuración de la disponibilidad que usa la web.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\Availability;
use App\Domain\CalendarDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AvailabilityForm;
use App\Models\CalendarBlock;
use App\Services\AvailabilityService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private AvailabilityService $availability) {}

    /** Mes del calendario (?mes=YYYY-MM; ?dia=YYYY-MM-DD para abrir un día). */
    public function index(Request $request): View
    {
        $today = $this->availability->today();
        $month = (string) $request->query('mes', '');
        $month = Availability::isMonth($month) ? $month : Availability::monthOf($today);
        $day = (string) $request->query('dia', '');

        return view('panel.calendar.index', [
            'data' => $this->availability->adminMonth($month),
            'selected' => CalendarDate::isValid($day) && str_starts_with($day, $month) ? $day : null,
            'prev' => Availability::addMonths($month, -1),
            'next' => Availability::addMonths($month, 1),
        ]);
    }

    /** Bloquea un día (con motivo opcional). */
    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:120'],
        ], ['date.*' => 'Elige un día válido']);
        $this->availability->block($data['date'], ($data['reason'] ?? null) ?: null, $request->user()->id);

        return $this->backToDay($data['date'])->with('success', 'Día bloqueado.');
    }

    /** Quita un bloqueo. */
    public function unblock(CalendarBlock $block): RedirectResponse
    {
        $date = substr((string) $block->date, 0, 10);
        $block->delete();

        return $this->backToDay($date)->with('success', 'Día desbloqueado.');
    }

    /** Configuración de disponibilidad y próximos bloqueos. */
    public function settings(SettingsService $settings): View
    {
        return view('panel.calendar.settings', [
            'rules' => $settings->availabilityRules(),
            'blocks' => $this->availability->upcomingBlocks(),
        ]);
    }

    /** Guarda las reglas; la web las usa desde la siguiente visita. */
    public function saveSettings(AvailabilityForm $form): RedirectResponse
    {
        $this->availability->saveRules($form->payload(), $form->user()->id);

        return redirect()->route('panel.calendar.settings')->with('success', 'Disponibilidad guardada. La web ya usa las nuevas reglas.');
    }

    /** Vuelve al calendario con el día abierto. */
    private function backToDay(string $date): RedirectResponse
    {
        return redirect()->route('panel.calendar', ['mes' => substr($date, 0, 7), 'dia' => $date]);
    }
}
