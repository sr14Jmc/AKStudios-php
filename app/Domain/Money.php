<?php

/**
 * Dinero en AK V5 (SPEC cap. 31.4): nunca números de punto flotante para
 * cálculos finales. Todo importe es un **entero en céntimos** con su moneda.
 * S/ 950.00 → 95000.
 *
 * Traslado de `codigo/packages/core/src/money.ts`.
 */

namespace App\Domain;

use InvalidArgumentException;

final readonly class Money
{
    /** Símbolo de cada moneda para mostrar. */
    private const SYMBOLS = ['PEN' => 'S/', 'USD' => 'US$'];

    private function __construct(public int $cents, public string $currency)
    {
        if (! isset(self::SYMBOLS[$currency])) {
            throw new InvalidArgumentException("Moneda no soportada: {$currency}");
        }
    }

    /** Crea un importe a partir de céntimos enteros. */
    public static function of(int $cents, string $currency = 'PEN'): self
    {
        return new self($cents, $currency);
    }

    /**
     * Soles "humanos" (950 o 950.5) a céntimos. Solo en el borde (datos de
     * catálogo escritos a mano), nunca en cálculos.
     */
    public static function soles(int|float $amount): self
    {
        return new self((int) round($amount * 100), 'PEN');
    }

    /** Cero en la moneda indicada. */
    public static function zero(string $currency = 'PEN'): self
    {
        return new self(0, $currency);
    }

    /** Suma otro importe de la misma moneda. */
    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    /** Resta otro importe de la misma moneda. */
    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    /** Multiplica por una cantidad entera (p. ej. 3 impresiones). */
    public function multiply(int $quantity): self
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException("La cantidad debe ser ≥ 0; se recibió {$quantity}");
        }

        return new self($this->cents * $quantity, $this->currency);
    }

    /**
     * Porcentaje del importe redondeado al céntimo (mitades hacia arriba).
     * Ejemplo: 50 % de S/ 870 → S/ 435 (adelanto, SPEC cap. 13.1).
     */
    public function percentOf(int $percent): self
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException("El porcentaje debe estar entre 0 y 100; se recibió {$percent}");
        }

        return new self(intdiv($this->cents * $percent * 2 + 100, 200), $this->currency);
    }

    /**
     * Suma una lista de importes; con lista vacía devuelve 0.
     *
     * @param  iterable<self>  $items
     */
    public static function sum(iterable $items, string $currency = 'PEN'): self
    {
        $total = self::zero($currency);
        foreach ($items as $item) {
            $total = $total->add($item);
        }

        return $total;
    }

    /** true si ambos importes son iguales (cantidad y moneda). */
    public function equals(self $other): bool
    {
        return $this->cents === $other->cents && $this->currency === $other->currency;
    }

    /** Para mostrar: 95000 → "S/ 950" y 105050 → "S/ 1,050.50" (sin ".00"). */
    public function format(): string
    {
        $abs = abs($this->cents);
        $decimals = $abs % 100 !== 0 ? 2 : 0;
        $value = number_format($abs / 100, $decimals, '.', ',');

        return ($this->cents < 0 ? '−' : '').self::SYMBOLS[$this->currency].' '.$value;
    }

    /**
     * Importe escrito por una persona → céntimos, sin punto flotante:
     * "1,800.50" → 180050, "S/ 950" → 95000. null si no es válido.
     */
    public static function parseInput(string $text): ?int
    {
        $clean = str_replace(',', '', preg_replace('/^S\/\s*/i', '', trim($text)));
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $clean, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    /** Céntimos → texto editable sin símbolo: 180050 → "1800.50", 95000 → "950". */
    public static function toInput(int $cents): string
    {
        $whole = intdiv($cents, 100);
        $fraction = $cents % 100;

        return $fraction === 0 ? (string) $whole : $whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }

    /** No se mezclan soles y dólares. */
    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("No se pueden operar monedas distintas: {$this->currency} y {$other->currency}");
        }
    }
}
