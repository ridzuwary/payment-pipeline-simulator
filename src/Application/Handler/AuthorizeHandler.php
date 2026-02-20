<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;
use PaymentSim\Domain\PreSettlementReviewDecider;
use PaymentSim\Domain\TransitionPolicy;

final class AuthorizeHandler implements CommandHandler
{
    public function __construct(
        private readonly PaymentRepository $repository,
        private readonly TransitionPolicy $policy,
        private readonly PreSettlementReviewDecider $decider,
    ) {
    }

    public function handle(Command $command): CommandOutcome
    {
        $payment = $this->repository->get($command->arguments['payment_id']);
        if ($payment === null) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => 'Payment not found.',
                'reason' => 'NOT_FOUND',
                'payment_id' => $command->arguments['payment_id'],
            ]);
        }

        if (!$this->policy->canAuthorize($payment->state())) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => 'Invalid transition for AUTHORIZE.',
                'reason' => 'INVALID_TRANSITION',
                'payment_id' => $payment->id(),
                'state' => $payment->state()->value,
            ]);
        }

        $target = $this->decider->decide($payment->money(), $payment->merchantId());
        $payment->authorizeTo($target);
        $this->repository->save($payment);

        return new CommandOutcome([
            'type' => 'ok',
            'line' => $command->line,
            'message' => 'Payment authorized.',
            'payment_id' => $payment->id(),
            'state' => $payment->state()->value,
        ]);
    }
}
