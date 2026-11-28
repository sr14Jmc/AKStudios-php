<?php

/**
 * Reportes (solo administradores): ?p=este-mes|mes-pasado|… elige un atajo;
 * ?desde=…&hasta=… un rango propio. También exporta los pagos a CSV.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\CalendarDate;
use App\Domain\Reports;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /** Cifras del negocio para el rango elegido. */
    public function index(Request $request): View
    {
        $today = CalendarDate::today(now());
        $from = (string) $request->query('desde', '');
        $to = (string) $request->query('hasta', '');
        $custom = $from !== '' || $to !== '';
        $error = $custom ? Reports::rangeError($from, $to) : null;
        $preset = $custom && ! $error ? null
            : (array_key_exists((string) $request->query('p'), Reports::PRESET_LABELS) ? (string) $request->query('p') : 'este-mes');
        $range = $preset ? Reports::presetRange($preset, $today) : ['from' => $from, 'to' => $to];

        return view('panel.reports.index', [
            'report' => $this->reports->build($range['from'], $range['to']),
            'preset' => $preset,
            'error' => $error,
        ]);
    }

    /** CSV de los pagos del rango (para Excel o el contador). */
    public function csv(Request $request): Response
    {
        $from = (string) $request->query('desde', '');
        $to = (string) $request->query('hasta', '');
        abort_if(Reports::rangeError($from, $to) !== null, 422, 'Rango no válido.');

        return response($this->reports->paymentsCsv($from, $to), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"pagos-{$from}-a-{$to}.csv\"",
            'Cache-Control' => 'no-store',
        ]);
    }
}
