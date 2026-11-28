<?php

/** Resumen: pantalla principal del panel (qué requiere atención hoy). */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\ReminderService;
use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Cifras del día y últimas solicitudes de la web. */
    public function __invoke(Request $request, SummaryService $summary, ReminderService $reminders): View
    {
        return view('panel.dashboard', [
            'user' => $request->user(),
            'summary' => $summary->get($request->user()->isAdmin()),
            'reminders' => $reminders->pending()['items'],
        ]);
    }
}
