<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;
use PaymentSim\Domain\PaymentState;
use PaymentSim\Domain\TransitionPolicy;

final class SettleHandler implements CommandHandler
{
    public function __construct(
        private readonly PaymentRepository $repository,
        private readonly TransitionPolicy $policy,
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

        if ($payment->state() === PaymentState::SETTLED) {
            return new CommandOutcome([
                'type' => 'ok',
                'line' => $command->line,
                'message' => 'SETTLE is idempotent; payment already settled.',
                'payment_id' => $payment->id(),
                'state' => $payment->state()->value,
            ]);
        }

        if (!$this->policy->canSettle($payment->state())) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => 'Invalid transition for SETTLE.',
                'reason' => 'INVALID_TRANSITION',
                'payment_id' => $payment->id(),
                'state' => $payment->state()->value,
            ]);
        }

        $payment->settle();
        $this->repository->save($payment);

        return new CommandOutcome([
            'type' => 'ok',
            'line' => $command->line,
            'message' => 'Payment settled.',
            'payment_id' => $payment->id(),
            'state' => $payment->state()->value,
        ]);
    }
}
