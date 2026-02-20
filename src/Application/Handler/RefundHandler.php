<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;
use PaymentSim\Domain\Money;
use PaymentSim\Domain\TransitionPolicy;

final class RefundHandler implements CommandHandler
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

        if (!$this->policy->canRefund($payment->state())) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => 'Invalid transition for REFUND.',
                'reason' => 'INVALID_TRANSITION',
                'payment_id' => $payment->id(),
                'state' => $payment->state()->value,
            ]);
        }

        $amount = $command->arguments['amount'];
        if ($amount !== null) {
            $amount = Money::from($amount, $payment->money()->currency())->amount();
        }

        $payment->refund($amount);
        $this->repository->save($payment);

        return new CommandOutcome([
            'type' => 'ok',
            'line' => $command->line,
            'message' => 'Payment refunded.',
            'payment_id' => $payment->id(),
            'state' => $payment->state()->value,
            'amount' => $amount,
        ]);
    }
}
