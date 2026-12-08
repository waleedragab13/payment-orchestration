<?php

namespace App\Modules\Notifications\Domain\Services;

final class RetryPolicy
{
    public function nextAttempt(int $attempt): \DateTimeInterface
    {
        $base = min(3600, 30 * (2 ** max(0, $attempt - 1)));
        $jitter = random_int(0, max(1, (int) floor($base * 0.2)));

        return now()->addSeconds($base + $jitter);
    }
}
