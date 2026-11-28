<?php

/**
 * Ajustes → Contrato: datos fijos que salen en todos los contratos
 * (representante y su DNI, dirección, contactos de la portada) y textos por
 * defecto de entrega y pago.
 *
 * Traslado de `contractSettingsSchema`.
 */

namespace App\Http\Requests\Panel;

use App\Domain\Contracts;

class ContractSettingsForm extends PanelFormRequest
{
    /** Plazos: una línea por plazo. */
    protected function prepareForValidation(): void
    {
        $this->merge(['deadlines' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->input('deadlines', '')))))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'place' => ['required', 'string', 'min:2', 'max:60'],
            'representative' => ['required', 'string', 'min:3', 'max:100'],
            'representativeDocument' => ['nullable', 'regex:/^\d{8,12}$/'],
            'address' => ['required', 'string', 'min:3', 'max:200'],
            'phone' => ['required', 'string', 'min:6', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'contacts' => ['nullable', 'array', 'max:4'],
            'contacts.*.name' => ['nullable', 'string', 'min:2', 'max:100'],
            'contacts.*.phone' => ['nullable', 'string', 'max:40'],
            'contacts.*.email' => ['nullable', 'email', 'max:191'],
            'videoFormat' => ['required', 'string', 'min:10', 'max:1000'],
            'photoFormat' => ['required', 'string', 'min:10', 'max:1000'],
            'deadlines' => ['required', 'array', 'min:1', 'max:12'],
            'deadlines.*' => ['string', 'min:2', 'max:400'],
            'balanceMoment' => ['required', 'string', 'min:5', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => 'Completa este campo',
            '*.min' => 'Completa este campo',
            '*.max' => 'Máximo :max caracteres',
            'representativeDocument.regex' => 'DNI de 8 dígitos',
            'email.email' => 'Correo no válido',
            'contacts.*.email.email' => 'Correo no válido',
            'contacts.*.name.min' => 'Escribe el nombre',
            'deadlines.required' => 'Al menos un plazo',
            'deadlines.min' => 'Al menos un plazo',
        ];
    }

    /** @return array<string, mixed> Ajustes listos para guardar (sin contactos vacíos). */
    public function payload(): array
    {
        $v = $this->validated();
        $clean = fn ($value) => Contracts::plainText((string) $value);
        $contacts = [];
        foreach ($v['contacts'] ?? [] as $c) {
            if (trim((string) ($c['name'] ?? '')) !== '') {
                $contacts[] = ['name' => $clean($c['name']), 'phone' => trim((string) ($c['phone'] ?? '')), 'email' => trim((string) ($c['email'] ?? ''))];
            }
        }

        return [
            'place' => $clean($v['place']),
            'representative' => $clean($v['representative']),
            'representativeDocument' => $v['representativeDocument'] ?? '',
            'address' => $clean($v['address']),
            'phone' => $clean($v['phone']),
            'email' => trim((string) ($v['email'] ?? '')),
            'contacts' => $contacts,
            'videoFormat' => $clean($v['videoFormat']),
            'photoFormat' => $clean($v['photoFormat']),
            'deadlines' => array_map($clean, $v['deadlines']),
            'balanceMoment' => $clean($v['balanceMoment']),
        ];
    }
}
