<?php

namespace App\Modules\Payments\Domain\Enums;

enum PaymentAttemptStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Unknown = 'unknown';

    public function isActive(): bool
    {
        // Unknown is intentionally active: a timeout may have created a provider-side
        // payment and cancellation/expiry must wait for reconciliation.
        return in_array($this, [self::Initiated, self::Pending, self::Processing, self::Unknown], true);
    }
}
