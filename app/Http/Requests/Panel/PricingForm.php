<?php

/**
 * Precio acordado de una reserva: base − descuento + recargo y % de
 * adelanto (SPEC cap. 13.1).
 *
 * Traslado de `reservationPricingSchema`.
 */

namespace App\Http\Requests\Panel;

class PricingForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'basePrice' => ['required', $this->soles()],
            'discount' => ['nullable', $this->soles()],
            'surcharge' => ['nullable', $this->soles()],
            'depositPercent' => ['required', 'integer', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['basePrice.required' => 'Escribe el precio', 'depositPercent.*' => 'Entre 0 y 100'];
    }

    /** @return array<string, mixed> Datos para PaymentService::setPricing. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'basePriceCents' => $this->cents($v['basePrice']),
            'discountCents' => $this->cents($v['discount'] ?? null),
            'surchargeCents' => $this->cents($v['surcharge'] ?? null),
            'depositPercent' => (int) $v['depositPercent'],
            'note' => $this->text($v['note'] ?? null),
        ];
    }
}
