<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;

final class StatusHandler implements CommandHandler
{
    public function __construct(private readonly PaymentRepository $repository)
    {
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

        return new CommandOutcome([
            'type' => 'status',
            'line' => $command->line,
            'message' => 'Payment status returned.',
            'payment_id' => $payment->id(),
            'state' => $payment->state()->value,
            'amount' => $payment->money()->amount(),
            'currency' => $payment->money()->currency(),
            'merchant_id' => $payment->merchantId(),
            'reason' => $payment->failureReason() ?? $payment->voidReasonCode(),
        ]);
    }
}
