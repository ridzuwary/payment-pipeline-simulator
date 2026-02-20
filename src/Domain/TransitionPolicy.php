<?php

declare(strict_types=1);

namespace PaymentSim\Domain;

final class TransitionPolicy
{
    public function canAuthorize(PaymentState $state): bool
    {
        return $state === PaymentState::INITIATED;
    }

    public function canCapture(PaymentState $state): bool
    {
        return in_array($state, [PaymentState::AUTHORIZED, PaymentState::PRE_SETTLEMENT_REVIEW], true);
    }

    public function canVoid(PaymentState $state): bool
    {
        return in_array($state, [PaymentState::INITIATED, PaymentState::AUTHORIZED], true);
    }

    public function canRefund(PaymentState $state): bool
    {
        return $state === PaymentState::CAPTURED;
    }

    public function canSettle(PaymentState $state): bool
    {
        return $state === PaymentState::CAPTURED;
    }
}
