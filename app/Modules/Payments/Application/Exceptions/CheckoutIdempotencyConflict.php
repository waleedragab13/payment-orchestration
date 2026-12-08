<?php

namespace App\Modules\Payments\Application\Exceptions;

use RuntimeException;

final class CheckoutIdempotencyConflict extends RuntimeException {}
