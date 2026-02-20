<?php

declare(strict_types=1);

namespace PaymentSim\Output;

use RuntimeException;

final class NdjsonRenderer
{
    public function __construct(private readonly bool $pretty = false)
    {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function render(array $payload): string
    {
        $flags = JSON_UNESCAPED_SLASHES;
        if ($this->pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }

        $encoded = json_encode($payload, $flags);
        if ($encoded === false) {
            throw new RuntimeException('Unable to encode response payload.');
        }

        return $encoded;
    }
}
