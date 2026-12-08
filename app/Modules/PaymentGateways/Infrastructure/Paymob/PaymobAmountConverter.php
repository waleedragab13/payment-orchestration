<?php

namespace App\Modules\PaymentGateways\Infrastructure\Paymob;

use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use InvalidArgumentException;

final class PaymobAmountConverter
{
    public function toMinorUnits(Money $money): string
    {
        $minor = $money->toMinorUnitsString();

        if (str_starts_with($minor, '-')) {
            throw new InvalidArgumentException('Paymob does not accept negative amounts.');
        }

        return $minor;
    }

    /** Paymob accepts a JSON number; reject values which cannot be represented as a PHP integer. */
    public function toProviderNumber(Money $money): int
    {
        $minor = $this->toMinorUnits($money);

        if (strlen($minor) > strlen((string) PHP_INT_MAX) || (strlen($minor) === strlen((string) PHP_INT_MAX) && strcmp($minor, (string) PHP_INT_MAX) > 0)) {
            throw new InvalidArgumentException('The amount is too large for the Paymob JSON amount field.');
        }

        return (int) $minor;
    }
}
