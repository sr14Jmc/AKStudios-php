<?php

/**
 * Fichas de clientes (CRM, SPEC cap. 13). Por ahora solo lo que necesitan
 * las solicitudes de la web; el resto llega con el panel.
 *
 * Traslado de `clients.service.ts`.
 */

namespace App\Services;

use App\Domain\Clients;
use App\Models\Client;

class ClientService
{
    /**
     * Ficha del cliente para una solicitud: si ya hay una con el mismo
     * teléfono (últimos 9 dígitos) se usa la más antigua y se completa el
     * correo si faltaba; si no, se crea una nueva. Devuelve su id.
     *
     * @param  array{fullName: string, phone: string, email?: ?string}  $contact
     */
    public function ensureForContact(array $contact): string
    {
        $key = Clients::phoneKey($contact['phone']);
        $email = ($contact['email'] ?? null) ?: null;

        if ($key !== '') {
            $existing = Client::query()->where('phone_key', $key)->orderBy('created_at')->first();
            if ($existing) {
                if (! $existing->email && $email) {
                    $existing->update(['email' => $email]);
                }

                return $existing->id;
            }
        }

        return Client::query()->create([
            'full_name' => $contact['fullName'],
            'phone' => $contact['phone'],
            'phone_key' => $key,
            'email' => $email,
        ])->id;
    }
}
