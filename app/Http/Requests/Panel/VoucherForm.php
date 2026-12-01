<?php

/**
 * Vale creado o editado en el panel (Catálogo → Vales): código (siempre
 * empieza con "AK"; si no lo trae se le agrega), descripción,
 * servicio opcional, vencimiento opcional, usos permitidos y si está activo.
 */

namespace App\Http\Requests\Panel;

use App\Domain\Vouchers;

class VoucherForm extends PanelFormRequest
{
    /** Normaliza el código antes de validarlo: mayúsculas y siempre con "AK" al inicio. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Vouchers::withPrefix($this->input('code'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:'.Vouchers::PATTERN, function (string $attr, mixed $value, \Closure $fail) {
                if (Vouchers::looksLikeClientCode((string) $value)) {
                    $fail('Ese formato (AK-2026-001) es de los códigos Cliente AK. Usa otro.');
                }
            }],
            'description' => ['required', 'string', 'min:3', 'max:120'],
            'serviceId' => ['nullable', 'string', 'exists:categories,id'],
            'expiresOn' => ['nullable', $this->calendarDate()],
            'maxUses' => ['required', 'integer', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.*' => 'De 3 a 40 letras, números o guiones',
            'description.*' => 'Escribe para qué es el vale (3 a 120 caracteres)',
            'serviceId.*' => 'Servicio no válido',
            'maxUses.*' => 'Un número de 1 a 10000',
            'notes.max' => 'Máximo 1000 caracteres',
        ];
    }

    /** @return array{code: string, description: string, serviceId: ?string, expiresOn: ?string, maxUses: int, active: bool, notes: ?string} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'code' => $v['code'],
            'description' => trim($v['description']),
            'serviceId' => ($v['serviceId'] ?? null) ?: null,
            'expiresOn' => ($v['expiresOn'] ?? null) ?: null,
            'maxUses' => (int) $v['maxUses'],
            'active' => $this->boolean('active'),
            'notes' => $this->text($v['notes'] ?? null),
        ];
    }
}
