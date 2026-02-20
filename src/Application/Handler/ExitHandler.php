<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;

final class ExitHandler implements CommandHandler
{
    public function handle(Command $command): CommandOutcome
    {
        return new CommandOutcome([
            'type' => 'exit',
            'line' => $command->line,
            'message' => 'Exit command received.',
        ], true);
    }
}
