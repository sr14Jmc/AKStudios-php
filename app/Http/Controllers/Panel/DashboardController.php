<?php

/** Resumen: pantalla principal del panel (qué requiere atención hoy y si el respaldo está al día). */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use App\Services\ReminderService;
use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Cifras del día, últimas solicitudes de la web y (a administradores) el estado del último respaldo. */
    public function __invoke(Request $request, SummaryService $summary, ReminderService $reminders, BackupService $backups): View
    {
        $admin = $request->user()->isAdmin();

        return view('panel.dashboard', [
            'user' => $request->user(),
            'summary' => $summary->get($admin),
            'reminders' => $reminders->pending()['items'],
            'backup' => $admin ? ($backups->status() ?? ['ok' => null]) : null,
        ]);
    }
}
