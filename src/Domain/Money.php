<?php

declare(strict_types=1);

namespace PaymentSim\Domain;

use InvalidArgumentException;

final class Money
{
    private function __construct(
        private readonly string $amount,
        private readonly string $currency,
    ) {
    }

    public static function from(string $amount, string $currency): self
    {
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Amount must be decimal with up to 2 places.');
        }

        $currency = strtoupper($currency);
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Currency must be a 3-letter code.');
        }

        return new self(self::normalize($amount), $currency);
    }

    public function amount(): string
    {
        return $this->amount;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public static function compareAmountStrings(string $left, string $right): int
    {
        $leftMinor = self::toMinorString(self::normalize($left));
        $rightMinor = self::toMinorString(self::normalize($right));

        if (strlen($leftMinor) !== strlen($rightMinor)) {
            return strlen($leftMinor) <=> strlen($rightMinor);
        }

        return $leftMinor <=> $rightMinor;
    }

    private static function normalize(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $fraction = str_pad($fraction, 2, '0');

        return ltrim($whole, '0') === '' ? '0.' . substr($fraction, 0, 2) : ltrim($whole, '0') . '.' . substr($fraction, 0, 2);
    }

    private static function toMinorString(string $normalized): string
    {
        return str_replace('.', '', $normalized);
    }
}
