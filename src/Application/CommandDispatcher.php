<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use PaymentSim\Application\Handler\CommandHandler;

final class CommandDispatcher
{
    /**
     * @param array<string, CommandHandler> $handlers
     */
    public function __construct(private readonly array $handlers)
    {
    }

    public function dispatch(Command $command): CommandOutcome
    {
        $handler = $this->handlers[$command->name] ?? null;
        if ($handler === null) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $command->line,
                'message' => sprintf('Unknown command: %s', $command->name),
                'reason' => 'UNKNOWN_COMMAND',
            ]);
        }

        return $handler->handle($command);
    }
}
