<?php

declare(strict_types=1);

namespace PaymentSim\Tests\Unit;

use PaymentSim\Domain\Money;
use PaymentSim\Domain\PaymentState;
use PaymentSim\Domain\PreSettlementReviewDecider;
use PHPUnit\Framework\TestCase;

final class PreSettlementReviewDeciderTest extends TestCase
{
    public function testThresholdTriggersReview(): void
    {
        $decider = new PreSettlementReviewDecider('500.00', []);

        self::assertSame(
            PaymentState::PRE_SETTLEMENT_REVIEW,
            $decider->decide(Money::from('500.00', 'MYR'), 'M01')
        );
    }

    public function testMerchantTriggersReview(): void
    {
        $decider = new PreSettlementReviewDecider('500.00', ['M99']);

        self::assertSame(
            PaymentState::PRE_SETTLEMENT_REVIEW,
            $decider->decide(Money::from('10.00', 'MYR'), 'M99')
        );
    }

    public function testDefaultIsAuthorized(): void
    {
        $decider = new PreSettlementReviewDecider('500.00', ['M99']);

        self::assertSame(
            PaymentState::AUTHORIZED,
            $decider->decide(Money::from('10.00', 'MYR'), 'M01')
        );
    }

    public function testInvalidEnvironmentThresholdFallsBackToDefault(): void
    {
        putenv('REVIEW_AMOUNT_THRESHOLD=foo');
        putenv('REVIEW_MERCHANTS');

        try {
            $decider = PreSettlementReviewDecider::fromEnvironment();
        } finally {
            putenv('REVIEW_AMOUNT_THRESHOLD');
        }

        self::assertSame(
            PaymentState::AUTHORIZED,
            $decider->decide(Money::from('10.00', 'MYR'), 'M01')
        );
    }
}
