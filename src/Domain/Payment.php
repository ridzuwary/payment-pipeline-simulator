<?php

declare(strict_types=1);

namespace PaymentSim\Domain;

final class Payment
{
    private ?string $voidReasonCode = null;
    private ?string $refundAmount = null;
    private ?string $failureReason = null;

    public function __construct(
        private readonly string $id,
        private readonly Money $money,
        private readonly string $merchantId,
        private PaymentState $state,
        private readonly int $createdAtIndex,
    ) {
    }

    public static function initiate(string $id, Money $money, string $merchantId, int $createdAtIndex): self
    {
        return new self($id, $money, $merchantId, PaymentState::INITIATED, $createdAtIndex);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function money(): Money
    {
        return $this->money;
    }

    public function merchantId(): string
    {
        return $this->merchantId;
    }

    public function state(): PaymentState
    {
        return $this->state;
    }

    public function createdAtIndex(): int
    {
        return $this->createdAtIndex;
    }

    public function voidReasonCode(): ?string
    {
        return $this->voidReasonCode;
    }

    public function refundAmount(): ?string
    {
        return $this->refundAmount;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }

    public function authorizeTo(PaymentState $target): void
    {
        $this->state = $target;
    }

    public function capture(): void
    {
        $this->state = PaymentState::CAPTURED;
    }

    public function void(?string $reasonCode): void
    {
        $this->state = PaymentState::VOIDED;
        $this->voidReasonCode = $reasonCode;
    }

    public function refund(?string $amount): void
    {
        $this->state = PaymentState::REFUNDED;
        $this->refundAmount = $amount;
    }

    public function settle(): void
    {
        $this->state = PaymentState::SETTLED;
    }

    public function markFailed(string $reason): void
    {
        $this->state = PaymentState::FAILED;
        $this->failureReason = $reason;
    }
}
