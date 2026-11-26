<?php

/**
 * Cálculo de precios de cotizaciones y reservas (SPEC cap. 13.1 y 30.1):
 *
 *   PRECIO FINAL = PRECIO BASE − DESCUENTO + RECARGO
 *   PRECIO BASE  = paquete + Σ(extra × cantidad)
 *
 * Es la ÚNICA fuente de verdad del cálculo: el cotizador de la web solo
 * muestra una estimación; el servidor recalcula antes de guardar.
 *
 * Traslado de `codigo/packages/core/src/pricing.ts`.
 */

namespace App\Domain;

use InvalidArgumentException;

final class Pricing
{
    /** Adelanto por defecto documentado en el SPEC (cap. 7.4). */
    public const DEFAULT_DEPOSIT_PERCENT = 50;

    /**
     * Desglose completo del precio.
     *
     * @param  list<array{id: string, unitPrice: Money, quantity: int}>  $extras
     * @return array{packagePrice: Money, extrasTotal: Money, base: Money, discount: Money, surcharge: Money, total: Money, depositPercent: int, deposit: Money, balance: Money}
     */
    public static function calculate(
        Money $packagePrice,
        array $extras = [],
        ?Money $discount = null,
        ?Money $surcharge = null,
        int $depositPercent = self::DEFAULT_DEPOSIT_PERCENT,
    ): array {
        $currency = $packagePrice->currency;
        $extrasTotal = Money::sum(array_map(fn ($e) => $e['unitPrice']->multiply($e['quantity']), $extras), $currency);
        $base = $packagePrice->add($extrasTotal);
        $discount ??= Money::zero($currency);
        $surcharge ??= Money::zero($currency);

        if ($discount->cents < 0 || $surcharge->cents < 0) {
            throw new InvalidArgumentException('Descuento y recargo deben ser importes positivos');
        }
        if ($discount->cents > $base->cents) {
            throw new InvalidArgumentException('El descuento no puede superar el precio base');
        }

        $total = $base->subtract($discount)->add($surcharge);
        $deposit = $total->percentOf($depositPercent);

        return [
            'packagePrice' => $packagePrice,
            'extrasTotal' => $extrasTotal,
            'base' => $base,
            'discount' => $discount,
            'surcharge' => $surcharge,
            'total' => $total,
            'depositPercent' => $depositPercent,
            'deposit' => $deposit,
            'balance' => $total->subtract($deposit),
        ];
    }
}
