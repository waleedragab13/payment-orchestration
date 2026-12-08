<?php

namespace App\Modules\PaymentGateways\Infrastructure\PayTabs;

use App\Modules\SharedKernel\Domain\ValueObjects\Money;
use InvalidArgumentException;

final class PayTabsAmountConverter
{
    public function toMajorUnits(Money $money): string
    {
        if (! $money->isPositive()) {
            throw new InvalidArgumentException('PayTabs does not accept non-positive amounts.');
        }

        return $money->amount;
    }

    public function toMinorUnits(string $amount, string $currency, int $minorUnits): string
    {
        return (new Money($amount, $currency, $minorUnits))->toMinorUnitsString();
    }
}
