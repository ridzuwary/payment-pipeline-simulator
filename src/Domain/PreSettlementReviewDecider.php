<?php

declare(strict_types=1);

namespace PaymentSim\Domain;

final class PreSettlementReviewDecider
{
    /**
     * @param list<string> $reviewMerchants
     */
    public function __construct(
        private readonly string $reviewThreshold = '1000.00',
        private readonly array $reviewMerchants = [],
    ) {
    }

    public static function fromEnvironment(): self
    {
        $threshold = getenv('REVIEW_AMOUNT_THRESHOLD');
        $threshold = is_string($threshold) && $threshold !== '' ? $threshold : '1000.00';
        if (!Money::isValidAmountString($threshold)) {
            $threshold = '1000.00';
        }

        $merchantsRaw = getenv('REVIEW_MERCHANTS');
        $merchants = [];
        if (is_string($merchantsRaw) && $merchantsRaw !== '') {
            foreach (explode(',', $merchantsRaw) as $merchant) {
                $merchant = trim($merchant);
                if ($merchant !== '') {
                    $merchants[] = $merchant;
                }
            }
        }

        return new self($threshold, $merchants);
    }

    public function decide(Money $money, string $merchantId): PaymentState
    {
        if (Money::compareAmountStrings($money->amount(), $this->reviewThreshold) >= 0) {
            return PaymentState::PRE_SETTLEMENT_REVIEW;
        }

        if (in_array($merchantId, $this->reviewMerchants, true)) {
            return PaymentState::PRE_SETTLEMENT_REVIEW;
        }

        return PaymentState::AUTHORIZED;
    }
}
