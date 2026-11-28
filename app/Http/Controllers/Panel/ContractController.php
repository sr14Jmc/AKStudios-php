<?php

/**
 * Contratos en el panel: preparar o editar el contrato de una reserva,
 * cambiar su estado (enviado, aceptado, anulado), ver el PDF y los datos
 * fijos del estudio (Ajustes → Contrato, solo administradores).
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ContractForm;
use App\Http\Requests\Panel\ContractSettingsForm;
use App\Models\Contract;
use App\Models\ReservationRequest;
use App\Services\ContractService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function __construct(private ContractService $contracts) {}

    /** Preparar o editar el contrato. Si ya está aceptado (bloqueado) vuelve a la reserva. */
    public function edit(ReservationRequest $reservation): View|RedirectResponse
    {
        $editor = $this->contracts->editor($reservation);
        if (! $editor['canEdit']) {
            return redirect()->route('panel.reservations.show', $reservation);
        }

        return view('panel.contracts.edit', ['r' => $reservation] + $editor);
    }

    /** Guarda el contrato (borrador) y vuelve a la reserva. */
    public function save(ContractForm $form, ReservationRequest $reservation): RedirectResponse
    {
        $this->contracts->save($reservation, $form->payload(), $form->user());

        return redirect()->to(route('panel.reservations.show', $reservation).'#contrato')->with('contractSaved', true);
    }

    /** Marca como enviado, aceptado o anulado (anular exige motivo). */
    public function status(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['enviado', 'aceptado', 'anulado'])],
            'note' => ['nullable', 'string', 'max:300', Rule::requiredIf($request->input('status') === 'anulado'), 'min:3'],
        ], ['note.*' => 'Escribe el motivo']);
        $this->contracts->changeStatus($contract, $data['status'], ($data['note'] ?? null) ?: null, $request->user());

        $messages = ['enviado' => 'Contrato marcado como enviado.', 'aceptado' => 'Contrato aceptado y bloqueado.', 'anulado' => 'Contrato anulado.'];

        return redirect()->to(route('panel.reservations.show', $contract->reservation_id).'#contrato')->with('success', $messages[$data['status']]);
    }

    /** PDF del contrato. */
    public function pdf(Contract $contract): Response
    {
        ['file' => $file, 'fileName' => $name] = $this->contracts->pdf($contract);

        return PdfService::response($file, $name);
    }

    /** Ajustes → Contrato. */
    public function settings(): View
    {
        return view('panel.contracts.settings', ['s' => $this->contracts->settings()]);
    }

    /** Guarda los datos fijos de los contratos. */
    public function saveSettings(ContractSettingsForm $form): RedirectResponse
    {
        $this->contracts->saveSettings($form->payload(), $form->user()->id);

        return redirect()->route('panel.contract')->with('success', 'Datos guardados. Los contratos nuevos (y los borradores que vuelvas a guardar) los usarán.');
    }
}
