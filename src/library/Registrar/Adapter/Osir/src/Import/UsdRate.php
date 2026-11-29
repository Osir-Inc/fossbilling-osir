<?php

declare(strict_types=1);

namespace Osir\FossBilling\Import;

use Osir\FossBilling\Exception\ValidationException;

/**
 * OSIR invoices in USD; a billing platform keeps its prices in its own currency. This is the one
 * place that converts between the two, so the direction is stated and tested once.
 *
 * The rate is the platform's own: how many USD one unit of its currency buys (FOSSBilling's
 * `currency.conversion_rate`, where an amount in the default currency times the rate gives the
 * amount in that currency). Converting USD into that currency therefore divides.
 *
 * Every conversion rounds UP to the cent. The result is a cost that decides selling prices, and a
 * cost rounded down is a cost that can be sold below what OSIR charges; half a cent of margin is
 * the cheapest possible insurance against that.
 */
final class UsdRate
{
    private function __construct(public readonly float $usdPerUnit) {}

    /**
     * @throws ValidationException when the platform's rate cannot be converted with
     */
    public static function of(float $usdPerUnit): self
    {
        if ($usdPerUnit <= 0.0 || !is_finite($usdPerUnit)) {
            throw new ValidationException('A currency conversion rate must be a positive number.');
        }

        return new self($usdPerUnit);
    }

    /** The platform's own currency: nothing to convert. */
    public static function same(): self
    {
        return new self(1.0);
    }

    public function convert(int $usdCents): int
    {
        if ($this->usdPerUnit === 1.0) {
            return $usdCents;
        }

        return (int) ceil($usdCents / $this->usdPerUnit);
    }
}
