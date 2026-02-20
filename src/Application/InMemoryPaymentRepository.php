<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use PaymentSim\Domain\Payment;

final class InMemoryPaymentRepository implements PaymentRepository
{
    /** @var array<string, Payment> */
    private array $items = [];

    /** @var list<string> */
    private array $order = [];

    private int $index = 0;

    public function get(string $paymentId): ?Payment
    {
        $payment = $this->items[$paymentId] ?? null;
        return $payment === null ? null : clone $payment;
    }

    public function save(Payment $payment): void
    {
        $id = $payment->id();
        if (!isset($this->items[$id])) {
            $this->order[] = $id;
        }

        $this->items[$id] = clone $payment;
    }

    public function all(): array
    {
        $payments = [];
        foreach ($this->order as $id) {
            $payments[] = clone $this->items[$id];
        }

        return $payments;
    }

    public function nextIndex(): int
    {
        $this->index++;
        return $this->index;
    }
}
