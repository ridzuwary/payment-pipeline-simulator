<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\PaymentRepository;
use PaymentSim\Domain\PaymentState;

final class SettlementHandler implements CommandHandler
{
    /** @var array<string, bool> */
    private array $batches = [];

    public function __construct(private readonly PaymentRepository $repository)
    {
    }

    public function handle(Command $command): CommandOutcome
    {
        $items = [];
        foreach ($this->repository->all() as $payment) {
            if ($payment->state() === PaymentState::SETTLED) {
                $items[] = $payment->id();
            }
        }

        $batchId = $command->arguments['batch_id'];
        $this->batches[$batchId] = true;

        return new CommandOutcome([
            'type' => 'settlement',
            'line' => $command->line,
            'message' => 'Settlement batch recorded.',
            'batch_id' => $batchId,
            'items' => $items,
            'count' => count($items),
        ]);
    }
}
