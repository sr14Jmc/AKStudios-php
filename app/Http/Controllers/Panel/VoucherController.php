<?php

/**
 * Vales del estudio en el panel (Catálogo → Vales): lista con su estado y
 * usos, generación por lotes (con su CSV para imprimir), alta, edición
 * (con las reservas que lo usaron) y borrado de los que nunca se usaron.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\Vouchers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\VoucherBatchForm;
use App\Http\Requests\Panel\VoucherForm;
use App\Models\Category;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $vouchers, private AvailabilityService $availability) {}

    /** Lista de vales (con ?lote=… resalta los recién generados, listos para imprimir). */
    public function index(Request $request): View
    {
        $batch = $request->string('lote')->toString();

        return view('panel.vouchers.index', [
            'vouchers' => $this->vouchers->list(),
            'today' => $this->availability->today(),
            'batch' => $batch !== '' ? $this->vouchers->batch($batch) : collect(),
            'batchId' => $batch,
        ]);
    }

    /** Formulario para generar varios vales. */
    public function generateForm(): View
    {
        return view('panel.vouchers.generate', ['services' => Category::query()->orderBy('sort_order')->get(['id', 'name'])]);
    }

    /** Genera el lote y vuelve a la lista con los códigos listos para imprimir. */
    public function generate(VoucherBatchForm $form): RedirectResponse
    {
        $data = $form->payload();
        $batch = $this->vouchers->generate($data['count'], $data, $form->user());

        return redirect()->route('panel.vouchers', ['lote' => $batch])
            ->with('success', $data['count'] === 1 ? 'Se generó 1 vale.' : "Se generaron {$data['count']} vales.");
    }

    /** Descarga los códigos de un lote (CSV para imprimir los vales). */
    public function batchCsv(string $batch): Response
    {
        abort_unless(Voucher::query()->where('batch', $batch)->exists(), 404);

        return response($this->vouchers->batchCsv($batch), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vales-'.$batch.'.csv"',
        ]);
    }

    /** Formulario de vale nuevo o existente. */
    public function form(?Voucher $voucher = null): View
    {
        if ($voucher) {
            $voucher->used = $this->vouchers->usedCount($voucher->code);
        }

        return view('panel.vouchers.form', [
            'voucher' => $voucher,
            'suggested' => Vouchers::suggestCode(),
            'services' => Category::query()->orderBy('sort_order')->get(['id', 'name']),
            'reservations' => $voucher ? $this->vouchers->reservations($voucher) : collect(),
        ]);
    }

    /** Guarda el vale. */
    public function save(VoucherForm $form, ?Voucher $voucher = null): RedirectResponse
    {
        $saved = $this->vouchers->save($voucher, $form->payload(), $form->user());

        return redirect()->route('panel.vouchers.edit', $saved)->with('success', $voucher ? 'Vale guardado.' : 'Vale creado. Ya se puede canjear al reservar.');
    }

    /** Borra un vale que nunca se usó. */
    public function destroy(Voucher $voucher): RedirectResponse
    {
        $this->vouchers->delete($voucher);

        return redirect()->route('panel.vouchers')->with('success', 'Vale eliminado.');
    }
}
