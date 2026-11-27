<?php

/**
 * Convertir una cotización en reserva (SPEC cap. 12.7). Todo es opcional:
 * por defecto se toman paquete, extras y precio de la cotización. Si la
 * fecha no está disponible, el equipo puede forzarla dejando el motivo.
 *
 * Traslado de `convertQuoteSchema`.
 */

namespace App\Http\Requests\Panel;

class ConvertQuoteForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'optionId' => ['nullable', 'string', 'max:20'],
            'basePrice' => ['nullable', $this->soles()],
            'keepExtra' => ['nullable', 'array'],
            'keepExtra.*' => ['string', 'max:64'],
            'discount' => ['nullable', $this->soles()],
            'surcharge' => ['nullable', $this->soles()],
            'depositPercent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'startTime' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'note' => ['nullable', 'string', 'max:300'],
            'override' => ['nullable', 'boolean'],
            'overrideReason' => ['required_if_accepted:override', 'nullable', 'string', 'min:3', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'depositPercent.*' => 'Entre 0 y 100',
            'startTime.regex' => 'Usa el formato HH:MM',
            'overrideReason.*' => 'Escribe el motivo para usar una fecha no disponible',
        ];
    }

    /** @return array<string, mixed> Datos para StaffQuoteService::convert. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'optionId' => $this->text($v['optionId'] ?? null),
            'basePriceCents' => $this->text($v['basePrice'] ?? null) === null ? null : $this->cents($v['basePrice']),
            // Sin la marca "keepExtrasSent" no se tocan los extras (se mantienen todos).
            'keepExtraIds' => $this->boolean('keepExtrasSent') ? ($v['keepExtra'] ?? []) : null,
            'discountCents' => $this->cents($v['discount'] ?? null),
            'surchargeCents' => $this->cents($v['surcharge'] ?? null),
            'depositPercent' => isset($v['depositPercent']) ? (int) $v['depositPercent'] : null,
            'startTime' => $this->text($v['startTime'] ?? null),
            'note' => $this->text($v['note'] ?? null),
            'overrideAvailability' => (bool) ($v['override'] ?? false),
            'overrideReason' => $this->text($v['overrideReason'] ?? null),
        ];
    }
}
