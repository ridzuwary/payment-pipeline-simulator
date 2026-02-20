<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;

final class ListHandler implements CommandHandler
{
    public function __construct(private readonly PaymentRepository $repository)
    {
    }

    public function handle(Command $command): CommandOutcome
    {
        $items = [];
        foreach ($this->repository->all() as $payment) {
            $items[] = [
                'payment_id' => $payment->id(),
                'state' => $payment->state()->value,
                'amount' => $payment->money()->amount(),
                'currency' => $payment->money()->currency(),
                'merchant_id' => $payment->merchantId(),
            ];
        }

        return new CommandOutcome([
            'type' => 'list',
            'line' => $command->line,
            'message' => 'Payment list returned.',
            'items' => $items,
            'count' => count($items),
        ]);
    }
}
