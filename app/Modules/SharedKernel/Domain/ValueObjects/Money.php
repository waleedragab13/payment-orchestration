<?php

namespace App\Modules\SharedKernel\Domain\ValueObjects;

use App\Modules\SharedKernel\Domain\Exceptions\CurrencyMismatch;
use InvalidArgumentException;

final readonly class Money
{
    public string $amount;

    public string $currency;

    public int $minorUnits;

    public function __construct(mixed $amount, string $currency, int $minorUnits)
    {
        if (! is_string($amount) || ! preg_match('/^-?\d+(?:\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException('Money must be supplied as a decimal string without exponent notation.');
        }

        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Currency must be an uppercase ISO 4217 code.');
        }

        if ($minorUnits < 0 || $minorUnits > 4) {
            throw new InvalidArgumentException('Currency minor units must be between 0 and 4.');
        }

        $this->amount = $this->normalize($amount, $minorUnits);
        $this->currency = $currency;
        $this->minorUnits = $minorUnits;
    }

    public function add(self $other): self
    {
        $this->assertCompatible($other);

        return new self(bcadd($this->amount, $other->amount, $this->minorUnits), $this->currency, $this->minorUnits);
    }

    public function subtract(self $other): self
    {
        $this->assertCompatible($other);

        return new self(bcsub($this->amount, $other->amount, $this->minorUnits), $this->currency, $this->minorUnits);
    }

    public function compare(self $other): int
    {
        $this->assertCompatible($other);

        return bccomp($this->amount, $other->amount, $this->minorUnits);
    }

    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', $this->minorUnits) > 0;
    }

    /** Exact integer minor units for a provider adapter; no floating-point conversion. */
    public function toMinorUnitsString(): string
    {
        return bcmul($this->amount, '1'.str_repeat('0', $this->minorUnits), 0);
    }

    /** @return array{amount: string, currency: string} */
    public function toArray(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    private function assertCompatible(self $other): void
    {
        if ($this->currency !== $other->currency || $this->minorUnits !== $other->minorUnits) {
            throw new CurrencyMismatch($this->currency, $other->currency);
        }
    }

    private function normalize(string $amount, int $minorUnits): string
    {
        $negative = str_starts_with($amount, '-');
        $unsigned = ltrim($amount, '-');
        [$integer, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $integer = ltrim($integer, '0') ?: '0';

        // DECIMAL(19,4) persistence pads values (for example, `10.00` becomes
        // `10.0000`). Extra trailing zeroes do not add precision and should be
        // accepted, while non-zero digits beyond the currency precision must
        // still be rejected.
        $fraction = rtrim($fraction, '0');

        if (strlen($integer) > 15 || strlen($fraction) > $minorUnits) {
            throw new InvalidArgumentException('The amount does not fit DECIMAL(19,4) or the currency precision.');
        }

        $fraction = str_pad($fraction, $minorUnits, '0');
        $isZero = $integer === '0' && trim($fraction, '0') === '';

        return ($negative && ! $isZero ? '-' : '').$integer.($minorUnits > 0 ? '.'.$fraction : '');
    }
}
