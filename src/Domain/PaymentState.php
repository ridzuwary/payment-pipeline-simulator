<?php

declare(strict_types=1);

namespace PaymentSim\Domain;

enum PaymentState: string
{
    case INITIATED = 'INITIATED';
    case AUTHORIZED = 'AUTHORIZED';
    case PRE_SETTLEMENT_REVIEW = 'PRE_SETTLEMENT_REVIEW';
    case CAPTURED = 'CAPTURED';
    case SETTLED = 'SETTLED';
    case VOIDED = 'VOIDED';
    case REFUNDED = 'REFUNDED';
    case FAILED = 'FAILED';
}
