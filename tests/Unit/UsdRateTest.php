<?php

declare(strict_types=1);

namespace Osir\FossBilling\Tests\Unit;

use Osir\FossBilling\Exception\ValidationException;
use Osir\FossBilling\Import\UsdRate;
use PHPUnit\Framework\TestCase;

/**
 * The one conversion between OSIR's USD and a shop's own currency. These tests pin the direction:
 * the rate is USD per one unit of the shop's currency, so converting USD into it divides. Getting
 * that backwards would price a EUR shop's TLDs about 20 % wrong in whichever direction hurts.
 */
final class UsdRateTest extends TestCase
{
    public function testTheShopsOwnCurrencyNeedsNoConversion(): void
    {
        self::assertSame(1050, UsdRate::same()->convert(1050));
        self::assertSame(1050, UsdRate::of(1.0)->convert(1050), 'a rate of exactly 1 is the same thing');
        self::assertSame(0, UsdRate::same()->convert(0));
    }

    public function testADearerDollarMeansFewerUnitsOfTheShopsCurrency(): void
    {
        // 1 EUR buys 1.25 USD, so 10.50 USD costs 8.40 EUR.
        self::assertSame(840, UsdRate::of(1.25)->convert(1050));
        // 1 GBP buys 1.60 USD: 7.99 USD is 4.99 GBP (4.993..., rounded up).
        self::assertSame(500, UsdRate::of(1.60)->convert(799));
    }

    public function testACheaperDollarMeansMoreUnitsOfTheShopsCurrency(): void
    {
        // 1 unit buys 0.50 USD, so 10.00 USD costs 20.00 of it.
        self::assertSame(2000, UsdRate::of(0.5)->convert(1000));
        self::assertSame(100_000, UsdRate::of(0.01)->convert(1000), 'a weak currency does not overflow or lose cents');
    }

    public function testConversionAlwaysRoundsUp(): void
    {
        // 10.50 / 1.08 = 9.7222...; a cost rounded down would let the TLD be sold below cost.
        self::assertSame(973, UsdRate::of(1.08)->convert(1050));
        self::assertSame(1, UsdRate::of(1_000_000.0)->convert(1), 'a positive cost never converts to nothing');
        foreach ([1, 7, 99, 100, 101, 1049, 1050, 123_456] as $cents) {
            $converted = UsdRate::of(1.37)->convert($cents);
            self::assertGreaterThanOrEqual($cents / 1.37, $converted, "rounded up for $cents");
            self::assertLessThan($cents / 1.37 + 1, $converted, "rounded up by less than a cent for $cents");
        }
    }

    public function testARateThatCannotBeConvertedWithIsRefused(): void
    {
        $refused = [];
        foreach ([0.0, -1.0, -0.5, INF, NAN] as $bad) {
            try {
                UsdRate::of($bad);
            } catch (ValidationException) {
                $refused[] = var_export($bad, true);
            }
        }
        self::assertSame(['0.0', '-1.0', '-0.5', 'INF', 'NAN'], $refused, 'every rate that cannot convert is refused');
    }

    public function testLargeAmountsStayExact(): void
    {
        // A premium name at 9999.00 USD in a shop whose unit buys 1.10 USD.
        self::assertSame(909_000, UsdRate::of(1.10)->convert(999_900));
    }
}
