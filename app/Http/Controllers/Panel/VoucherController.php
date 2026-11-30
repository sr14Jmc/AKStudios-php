<?php

/**
 * Vales del estudio en el panel (Catálogo → Vales): lista con su estado y
 * usos, alta, edición (con las reservas que lo usaron) y borrado de los que
 * nunca se usaron.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\Vouchers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\VoucherForm;
use App\Models\Category;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $vouchers, private AvailabilityService $availability) {}

    /** Lista de vales. */
    public function index(): View
    {
        return view('panel.vouchers.index', ['vouchers' => $this->vouchers->list(), 'today' => $this->availability->today()]);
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
