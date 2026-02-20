<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use PaymentSim\Input\CommandParser;
use PaymentSim\Input\LineReader;
use PaymentSim\Input\LineTokenizer;
use PaymentSim\Output\NdjsonRenderer;
use InvalidArgumentException;
use Throwable;

final class PaymentSimulationApp
{
    public function __construct(
        private readonly LineTokenizer $tokenizer,
        private readonly CommandParser $parser,
        private readonly CommandDispatcher $dispatcher,
        private readonly NdjsonRenderer $renderer,
    ) {
    }

    /**
     * @param resource $stdout
     */
    public function run(LineReader $reader, $stdout): int
    {
        try {
            foreach ($reader->read() as [$lineNo, $line]) {
                $outcome = $this->processLine($lineNo, $line);
                fwrite($stdout, $this->renderer->render($outcome->payload) . PHP_EOL);

                if ($outcome->shouldExit) {
                    return 0;
                }
            }
        } catch (Throwable $e) {
            fwrite($stdout, $this->renderer->render([
                'type' => 'error',
                'line' => 0,
                'message' => 'Input processing failed.',
                'reason' => 'INTERNAL_ERROR',
            ]) . PHP_EOL);
            return 1;
        }

        return 0;
    }

    private function processLine(int $lineNo, string $line): CommandOutcome
    {
        try {
            $tokens = $this->tokenizer->tokenize($line);
            $command = $this->parser->parse($tokens, $lineNo);
            return $this->dispatcher->dispatch($command);
        } catch (ParseException $e) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $lineNo,
                'message' => $e->getMessage(),
                'reason' => $e->reason,
            ]);
        } catch (InvalidArgumentException $e) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $lineNo,
                'message' => $e->getMessage(),
                'reason' => 'INVALID_ARGUMENTS',
            ]);
        } catch (Throwable) {
            return new CommandOutcome([
                'type' => 'error',
                'line' => $lineNo,
                'message' => 'Internal processing error.',
                'reason' => 'INTERNAL_ERROR',
            ]);
        }
    }
}
