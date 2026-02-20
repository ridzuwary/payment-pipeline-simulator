<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use RuntimeException;

final class ParseException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
    ) {
        parent::__construct($message);
    }
}
