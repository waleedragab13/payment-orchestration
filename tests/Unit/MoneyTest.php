<?php

namespace Tests\Unit;

use App\Modules\SharedKernel\Domain\Exceptions\CurrencyMismatch;
use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_money_supports_zero_negative_and_arithmetic_without_float_conversion(): void
    {
        $zero = new Money('0', 'EGP', 2);
        $negative = new Money('-50.00', 'EGP', 2);

        $this->assertSame(['amount' => '0.00', 'currency' => 'EGP'], $zero->toArray());
        $this->assertSame('150.00', $zero->add(new Money('150.00', 'EGP', 2))->amount);
        $this->assertSame('-100.00', $negative->subtract(new Money('50.00', 'EGP', 2))->amount);
    }

    public function test_currency_mismatch_is_rejected(): void
    {
        $this->expectException(CurrencyMismatch::class);
        (new Money('100.00', 'EGP', 2))->add(new Money('100.00', 'USD', 2));
    }

    public function test_decimal_precision_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money('10.001', 'EGP', 2);
    }

    public function test_decimal_storage_padding_with_trailing_zeroes_is_accepted(): void
    {
        $this->assertSame('10.00', (new Money('10.0000', 'EGP', 2))->amount);
    }

    public function test_decimal_storage_bounds_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money('1000000000000000.0000', 'EGP', 4);
    }

    public function test_bcmath_comparison_and_minor_unit_serialization_are_exact(): void
    {
        $amount = new Money('2500.00', 'EGP', 2);

        $this->assertTrue($amount->equals(new Money('2500', 'EGP', 2)));
        $this->assertSame('250000', $amount->toMinorUnitsString());
    }
}
