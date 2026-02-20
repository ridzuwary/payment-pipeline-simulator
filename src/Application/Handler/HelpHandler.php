<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;
use PaymentSim\Application\HelpPayloadFactory;

final class HelpHandler implements CommandHandler
{
    public function handle(Command $command): CommandOutcome
    {
        return new CommandOutcome(HelpPayloadFactory::payload($command->line));
    }
}
