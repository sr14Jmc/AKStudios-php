<?php

/**
 * Solicitudes de cotización (SPEC cap. 12). Por ahora, la que llega desde
 * la web (/cotizar); el panel se agrega en la etapa 3.
 *
 * Al crear:
 * 1. Si llega dos veces con la misma clave de idempotencia (doble clic, mala
 *    conexión), se devuelve la primera sin duplicar (cap. 32.5).
 * 2. Se valida la fecha (solo la anticipación mínima: no ocupa cupo).
 * 3. El precio se RECALCULA aquí con el catálogo de la base (Domain\Pricing,
 *    la misma regla que muestra la web). Lo que mande el navegador nunca es
 *    la autoridad (cap. 12.4).
 * 4. Se guarda una copia del paquete y extras (snapshot, cap. 12.8).
 * 5. Código AK-COT-AAAA-NNNN y enlace a la ficha del cliente por teléfono.
 * 6. Código Cliente AK de quien lo recomendó (opcional): se comprueba que
 *    exista y que no sea el del propio cliente.
 *
 * Traslado de `createQuoteRequest` y `buildSnapshot` de `quotes.service.ts`.
 */

namespace App\Services;

use App\Domain\Money;
use App\Domain\Pricing;
use App\Domain\RequestStatus;
use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use App\Models\QuoteRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class QuoteService
{
    public function __construct(
        private AvailabilityService $availability,
        private RequestService $requests,
        private ClientService $clients,
    ) {}

    /**
     * Registra una solicitud de cotización de la web.
     *
     * @param  array<string, mixed>  $data  datos ya validados (QuoteRequestForm)
     * @return array{code: string, status: string, duplicate: bool}
     *
     * @throws RequestRejected
     */
    public function createPublic(array $data): array
    {
        $key = $data['idempotencyKey'] ?? null;
        if ($key && ($existing = QuoteRequest::query()->where('idempotency_key', $key)->first())) {
            return ['code' => $existing->code, 'status' => $existing->status, 'duplicate' => true];
        }

        $this->availability->assertMinimumNotice($data['eventDate']);
        [$packageId, $categoryId, $snapshot] = $this->buildSnapshot($data);
        $referral = $this->clients->referrerCode($data['referralCode'] ?? null, (string) $data['phone']);
        $year = (int) substr($this->availability->today(), 0, 4);

        try {
            return DB::transaction(function () use ($data, $packageId, $categoryId, $snapshot, $referral, $year, $key) {
                $quote = QuoteRequest::query()->create([
                    'code' => RequestStatus::quoteCode($year, $this->requests->nextSequence("COT-{$year}")),
                    'status' => 'en_revision',
                    'package_id' => $packageId,
                    'category_id' => $categoryId,
                    'snapshot' => $snapshot,
                    'event_type' => $data['eventType'],
                    'event_date' => $data['eventDate'],
                    'location' => $data['location'] ?? null,
                    'guests' => $data['guests'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'client_name' => $data['fullName'],
                    'client_phone' => $data['phone'],
                    'client_email' => ($data['email'] ?? null) ?: null,
                    'client_id' => $this->clients->ensureForContact($data),
                    'referral_code' => $referral,
                    'source' => 'web',
                    'options' => [],
                    'idempotency_key' => $key,
                ]);
                $this->requests->recordEvent('quote', $quote->id, null, 'en_revision', 'Solicitud web'.($referral ? " · recomendado por {$referral}" : ''));

                return ['code' => $quote->code, 'status' => $quote->status, 'duplicate' => false];
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dos envíos simultáneos con la misma clave: el segundo choca con
            // la restricción única y se devuelve el primero.
            $existing = $key ? QuoteRequest::query()->where('idempotency_key', $key)->first() : null;
            if (! $existing) {
                throw $e;
            }

            return ['code' => $existing->code, 'status' => $existing->status, 'duplicate' => true];
        }
    }

    /**
     * Paquete, categoría y copia congelada (nombres y precios de hoy).
     * En una propuesta a medida no hay precio: el estudio lo define.
     *
     * @return array{0: ?string, 1: ?string, 2: array<string, mixed>}
     *
     * @throws RequestRejected
     */
    private function buildSnapshot(array $data): array
    {
        // Extras: solo los activos que existen; se ignoran ids desconocidos.
        // Un extra sin cantidad (casilla) vale siempre 1.
        $wanted = collect($data['extras'] ?? [])->keyBy('extraId');
        $chosen = Extra::query()->whereIn('id', $wanted->keys())->where('active', true)->orderBy('sort_order')->get()
            ->map(fn (Extra $e) => [
                'id' => $e->id,
                'name' => $e->name,
                'unitPriceCents' => $e->unit_price_cents,
                'quantity' => $e->allows_quantity ? (int) $wanted[$e->id]['quantity'] : 1,
            ])->values()->all();

        if ($data['packageId'] === WebContentService::CUSTOM_PACKAGE_ID) {
            $categoryId = isset($data['categoryId']) ? Category::query()->whereKey($data['categoryId'])->value('id') : null;

            return [null, $categoryId, [
                'packageName' => null,
                'categoryName' => $categoryId ? Category::query()->whereKey($categoryId)->value('name') : null,
                'packagePriceCents' => null,
                'extras' => $chosen,
                'totalCents' => null,
                'depositCents' => null,
            ]];
        }

        $package = Package::query()->with('category')->whereKey($data['packageId'])->where('active', true)->first();
        if (! $package) {
            throw new RequestRejected('PACKAGE_UNAVAILABLE', 400, 'El paquete elegido ya no está disponible. Elige otro, por favor.', ['packageId' => 'Paquete no disponible']);
        }

        $price = Pricing::calculate(
            Money::of($package->price_cents),
            array_map(fn ($e) => ['id' => $e['id'], 'unitPrice' => Money::of($e['unitPriceCents']), 'quantity' => $e['quantity']], $chosen),
            depositPercent: $package->deposit_percent,
        );

        // La categoría sale del paquete (no de lo que diga el navegador).
        return [$package->id, $package->category_id, [
            'packageName' => $package->name,
            'categoryName' => $package->category?->name,
            'packagePriceCents' => $package->price_cents,
            'extras' => $chosen,
            'totalCents' => $price['total']->cents,
            'depositCents' => $price['deposit']->cents,
        ]];
    }
}
