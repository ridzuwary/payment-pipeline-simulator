<?php

declare(strict_types=1);

namespace PaymentSim\Application;

final class Command
{
    /**
     * @param array<string, mixed> $arguments
     */
    public function __construct(
        public readonly string $name,
        public readonly array $arguments,
        public readonly int $line,
    ) {
    }
}
