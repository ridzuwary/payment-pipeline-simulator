<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use PaymentSim\Domain\Payment;

interface PaymentRepository
{
    public function get(string $paymentId): ?Payment;

    public function save(Payment $payment): void;

    /**
     * @return list<Payment>
     */
    public function all(): array;

    public function nextIndex(): int;
}
