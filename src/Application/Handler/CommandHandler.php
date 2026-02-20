<?php

declare(strict_types=1);

namespace PaymentSim\Application\Handler;

use PaymentSim\Application\Command;
use PaymentSim\Application\CommandOutcome;

interface CommandHandler
{
    public function handle(Command $command): CommandOutcome;
}
