<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;

final class AuditHandler implements CommandHandler
{
    public function handle(Command $command): CommandOutcome
    {
        return new CommandOutcome([
            'type' => 'audit',
            'line' => $command->line,
            'message' => 'Audit acknowledged.',
            'payment_id' => $command->arguments['payment_id'],
        ]);
    }
}
