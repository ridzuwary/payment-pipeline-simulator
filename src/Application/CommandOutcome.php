<?php

declare(strict_types=1);

namespace PaymentSim\Application;

final class CommandOutcome
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly bool $shouldExit = false,
    ) {
    }
}
