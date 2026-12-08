<?php

namespace Tests\Sprint07;

use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyInvariantTest extends TestCase
{
    #[DataProvider('invalidAmountProvider')]
    public function test_amount_must_be_a_decimal_string_without_float_or_exponent(mixed $amount): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Money($amount, 'EGP', 2);
    }

    public static function invalidAmountProvider(): iterable
    {
        yield 'float' => [10.25];
        yield 'exponent' => ['1e2'];
        yield 'plus sign' => ['+1.00'];
        yield 'empty' => [''];
        yield 'too precise' => ['10.001'];
    }

    public function test_zero_is_normalized_without_negative_zero(): void
    {
        $this->assertSame('0.00', (new Money('-000.00', 'EGP', 2))->amount);
    }

    public function test_minor_units_are_exact_decimal_strings(): void
    {
        $this->assertSame('123456789', (new Money('1234567.89', 'EGP', 2))->toMinorUnitsString());
    }
}
