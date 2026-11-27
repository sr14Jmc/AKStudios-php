<?php

/**
 * Registrar un pago o reembolso (SPEC cap. 13.2). La fecha es la del pago
 * real (no puede ser futura) y lleva una clave para no registrarlo dos veces.
 *
 * Traslado de `paymentInputSchema`.
 */

namespace App\Http\Requests\Panel;

use App\Domain\CalendarDate;
use App\Domain\Payments;
use Illuminate\Validation\Rule;

class PaymentForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(array_keys(Payments::KIND_LABELS))],
            'amount' => ['required', $this->soles(), function (string $a, mixed $value, \Closure $fail) {
                if ($this->cents((string) $value) < 1) {
                    $fail('El importe debe ser mayor que 0');
                }
            }],
            'paidOn' => ['required', $this->calendarDate(), function (string $a, mixed $value, \Closure $fail) {
                if (is_string($value) && CalendarDate::isValid($value) && $value > CalendarDate::today(now())) {
                    $fail('La fecha del pago no puede ser futura');
                }
            }],
            'method' => ['required', Rule::in(array_keys(Payments::METHOD_LABELS))],
            'operationNumber' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
            'idempotencyKey' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Escribe el importe',
            'paidOn.required' => 'Elige la fecha del pago',
            'method.*' => 'Elige el medio de pago',
        ];
    }

    /** @return array<string, mixed> Datos para PaymentService::create. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'kind' => $v['kind'],
            'amountCents' => $this->cents($v['amount']),
            'paidOn' => $v['paidOn'],
            'method' => $v['method'],
            'operationNumber' => $this->text($v['operationNumber'] ?? null),
            'note' => $this->text($v['note'] ?? null),
            'idempotencyKey' => $v['idempotencyKey'] ?? null,
        ];
    }
}
