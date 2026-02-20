<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;
use PaymentSim\Domain\Money;
use PaymentSim\Domain\Payment;

final class CreateHandler implements CommandHandler
{
    public function __construct(private readonly PaymentRepository $repository)
    {
    }

    public function handle(Command $command): CommandOutcome
    {
        $paymentId = $command->arguments['payment_id'];
        $incomingMoney = Money::from($command->arguments['amount'], $command->arguments['currency']);
        $merchantId = $command->arguments['merchant_id'];

        $existing = $this->repository->get($paymentId);
        if ($existing !== null) {
            if ($existing->money()->equals($incomingMoney) && $existing->merchantId() === $merchantId) {
                return new CommandOutcome([
                    'type' => 'ok',
                    'line' => $command->line,
                    'message' => 'CREATE is idempotent; existing payment retained.',
                    'payment_id' => $existing->id(),
                    'state' => $existing->state()->value,
                    'amount' => $existing->money()->amount(),
                    'currency' => $existing->money()->currency(),
                    'merchant_id' => $existing->merchantId(),
                ]);
            }

            $existing->markFailed('CREATE_CONFLICT');
            $this->repository->save($existing);

            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => 'CREATE conflict detected for existing payment.',
                'reason' => 'CREATE_CONFLICT',
                'payment_id' => $paymentId,
                'state' => $existing->state()->value,
            ]);
        }

        $payment = Payment::initiate(
            $paymentId,
            $incomingMoney,
            $merchantId,
            $this->repository->nextIndex(),
        );
        $this->repository->save($payment);

        return new CommandOutcome([
            'type' => 'ok',
            'line' => $command->line,
            'message' => 'Payment created.',
            'payment_id' => $payment->id(),
            'state' => $payment->state()->value,
            'amount' => $payment->money()->amount(),
            'currency' => $payment->money()->currency(),
            'merchant_id' => $payment->merchantId(),
        ]);
    }
}
