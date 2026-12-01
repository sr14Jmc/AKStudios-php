<?php

/**
 * Generar varios vales de una vez (Panel → Vales → Generar vales): cuántos,
 * para qué son, servicio opcional, vencimiento opcional y usos por vale.
 * Cada vale recibe su propio código "AK-XXXXXX".
 */

namespace App\Http\Requests\Panel;

use App\Domain\Vouchers;

class VoucherBatchForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'count' => ['required', 'integer', 'min:1', 'max:'.Vouchers::MAX_BATCH],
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
            'count.*' => 'Un número de 1 a '.Vouchers::MAX_BATCH,
            'description.*' => 'Escribe para qué son los vales (3 a 120 caracteres)',
            'serviceId.*' => 'Servicio no válido',
            'maxUses.*' => 'Un número de 1 a 10000',
            'notes.max' => 'Máximo 1000 caracteres',
        ];
    }

    /** @return array{count: int, description: string, serviceId: ?string, expiresOn: ?string, maxUses: int, notes: ?string} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'count' => (int) $v['count'],
            'description' => trim($v['description']),
            'serviceId' => ($v['serviceId'] ?? null) ?: null,
            'expiresOn' => ($v['expiresOn'] ?? null) ?: null,
            'maxUses' => (int) $v['maxUses'],
            'notes' => $this->text($v['notes'] ?? null),
        ];
    }
}
