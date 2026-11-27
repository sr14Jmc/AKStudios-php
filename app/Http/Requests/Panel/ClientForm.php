<?php

/**
 * Ficha de cliente creada o editada desde el panel (SPEC cap. 9.5). El DNI
 * y las notas son privados: solo los ve el equipo.
 *
 * Traslado de `clientInputSchema`.
 */

namespace App\Http\Requests\Panel;

class ClientForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'documentId' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fullName.*' => 'Escribe el nombre completo',
            'phone.*' => 'Escribe un número de WhatsApp válido',
            'email.*' => 'Correo no válido',
            'documentId.max' => 'Máximo 20 caracteres',
        ];
    }

    /** @return array{fullName: string, phone: string, email: ?string, documentId: ?string, notes: ?string} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'fullName' => trim($v['fullName']),
            'phone' => trim($v['phone']),
            'email' => $this->text($v['email'] ?? null),
            'documentId' => $this->text($v['documentId'] ?? null),
            'notes' => $this->text($v['notes'] ?? null),
        ];
    }
}
