<?php

/**
 * Cotización armada por el equipo (Panel → Cotizaciones → Nueva).
 * Se indica una ficha existente (clientMode=buscar + clientId) o los datos
 * de un cliente nuevo. De 1 a 4 alternativas; de cada una solo llegan ids,
 * cantidades y montos escritos por el equipo (precio a medida y descuento):
 * los precios del catálogo los pone el servidor.
 *
 * Traslado de `staffQuoteSchema` y `quoteOptionInputSchema`.
 */

namespace App\Http\Requests\Panel;

use App\Services\StaffQuoteService;
use App\Services\WebContentService;

class StaffQuoteForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $custom = WebContentService::CUSTOM_PACKAGE_ID;

        return [
            'clientMode' => ['required', 'in:buscar,nuevo'],
            'clientId' => ['required_if:clientMode,buscar', 'nullable', 'uuid'],
            'fullName' => ['required_if:clientMode,nuevo', 'nullable', 'string', 'min:3', 'max:120'],
            'phone' => ['required_if:clientMode,nuevo', 'nullable', 'string', 'regex:/^\+?[0-9\s-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'eventType' => ['required', 'string', 'min:2', 'max:80'],
            'eventDate' => ['required', $this->calendarDate()],
            'location' => ['nullable', 'string', 'max:160'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'validUntil' => ['nullable', $this->calendarDate()],
            'idempotencyKey' => ['nullable', 'uuid'],
            'options' => ['required', 'array', 'min:1', 'max:'.StaffQuoteService::MAX_OPTIONS],
            'options.*.label' => ['required', 'string', 'max:40'],
            'options.*.packageId' => ['required', 'string', 'max:64'],
            'options.*.customName' => ["required_if:options.*.packageId,{$custom}", 'nullable', 'string', 'min:2', 'max:80'],
            'options.*.customPrice' => ["required_if:options.*.packageId,{$custom}", 'nullable', $this->soles()],
            'options.*.customDeliverables' => ['nullable', 'string', 'max:2400'],
            'options.*.extras' => ['nullable', 'array', 'max:30'],
            'options.*.extras.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'options.*.discount' => ['nullable', $this->soles()],
            'options.*.note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'clientId.required_if' => 'Elige un cliente o escribe sus datos',
            'clientId.uuid' => 'Elige un cliente de la lista',
            'fullName.required_if' => 'Escribe el nombre completo',
            'fullName.min' => 'Escribe el nombre completo',
            'phone.required_if' => 'Escribe un número de WhatsApp válido',
            'phone.regex' => 'Escribe un número de WhatsApp válido',
            'email.email' => 'Correo no válido',
            'eventType.required' => 'Indica el tipo de evento',
            'eventType.min' => 'Indica el tipo de evento',
            'eventDate.required' => 'Elige una fecha válida',
            'guests.integer' => 'Escribe un número entero',
            'options.required' => 'Agrega al menos una alternativa',
            'options.max' => 'Máximo '.StaffQuoteService::MAX_OPTIONS.' alternativas',
            'options.*.label.required' => 'Ponle un nombre',
            'options.*.packageId.required' => 'Elige un paquete',
            'options.*.customName.required_if' => 'Escribe el nombre de la propuesta',
            'options.*.customName.min' => 'Escribe el nombre de la propuesta',
            'options.*.customPrice.required_if' => 'Escribe el precio',
            'options.*.extras.*.*' => 'Cantidad no válida',
        ];
    }

    /**
     * Datos listos para StaffQuoteService::create (montos en céntimos,
     * entregables como lista).
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $v = $this->validated();
        $byClient = $v['clientMode'] === 'buscar';

        return [
            'clientId' => $byClient ? $v['clientId'] : null,
            'fullName' => $byClient ? null : trim($v['fullName']),
            'phone' => $byClient ? null : trim($v['phone']),
            'email' => $byClient ? null : $this->text($v['email'] ?? null),
            'eventType' => trim($v['eventType']),
            'eventDate' => $v['eventDate'],
            'location' => $this->text($v['location'] ?? null),
            'guests' => $v['guests'] ?? null,
            'notes' => $this->text($v['notes'] ?? null),
            'validUntil' => $v['validUntil'] ?? null,
            'idempotencyKey' => $v['idempotencyKey'] ?? null,
            'options' => array_map(fn (array $o) => [
                'label' => trim($o['label']),
                'packageId' => $o['packageId'],
                'customName' => $this->text($o['customName'] ?? null),
                'customPriceCents' => isset($o['customPrice']) ? $this->cents($o['customPrice']) : null,
                'customDeliverables' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($o['customDeliverables'] ?? ''))))),
                'extras' => array_map('intval', $o['extras'] ?? []),
                'discountCents' => $this->cents($o['discount'] ?? null),
                'note' => $this->text($o['note'] ?? null),
            ], array_values($v['options'])),
        ];
    }
}
