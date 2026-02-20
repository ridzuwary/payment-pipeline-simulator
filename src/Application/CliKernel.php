<?php

declare(strict_types=1);

namespace PaymentSim\Application;

use PaymentSim\Application\Handler\AuditHandler;
use PaymentSim\Application\Handler\AuthorizeHandler;
use PaymentSim\Application\Handler\CaptureHandler;
use PaymentSim\Application\Handler\CreateHandler;
use PaymentSim\Application\Handler\ExitHandler;
use PaymentSim\Application\Handler\HelpHandler;
use PaymentSim\Application\Handler\ListHandler;
use PaymentSim\Application\Handler\RefundHandler;
use PaymentSim\Application\Handler\SettleHandler;
use PaymentSim\Application\Handler\SettlementHandler;
use PaymentSim\Application\Handler\StatusHandler;
use PaymentSim\Application\Handler\VoidHandler;
use PaymentSim\Domain\PreSettlementReviewDecider;
use PaymentSim\Domain\TransitionPolicy;
use PaymentSim\Input\CommandParser;
use PaymentSim\Input\LineReader;
use PaymentSim\Input\LineTokenizer;
use PaymentSim\Output\NdjsonRenderer;
use RuntimeException;

final class CliKernel
{
    /**
     * @param list<string> $argv
     * @param resource $stdin
     * @param resource $stdout
     */
    public function run(array $argv, $stdin, $stdout): int
    {
        try {
            [$pretty, $help, $file] = $this->parseOptions($argv);
        } catch (RuntimeException $e) {
            fwrite($stdout, json_encode([
                'type' => 'error',
                'line' => 0,
                'message' => $e->getMessage(),
                'reason' => 'INPUT_ERROR',
            ], JSON_UNESCAPED_SLASHES) . PHP_EOL);
            return 1;
        }

        if ($help) {
            $renderer = new NdjsonRenderer($pretty);
            fwrite($stdout, $renderer->render(HelpPayloadFactory::payload(0)) . PHP_EOL);
            return 0;
        }

        try {
            $reader = LineReader::fromInput($file, $stdin);
        } catch (RuntimeException $e) {
            fwrite($stdout, json_encode([
                'type' => 'error',
                'line' => 0,
                'message' => $e->getMessage(),
                'reason' => 'INPUT_ERROR',
            ], JSON_UNESCAPED_SLASHES) . PHP_EOL);
            return 1;
        }

        $repository = new InMemoryPaymentRepository();
        $policy = new TransitionPolicy();
        $decider = PreSettlementReviewDecider::fromEnvironment();

        $dispatcher = new CommandDispatcher([
            'CREATE' => new CreateHandler($repository),
            'AUTHORIZE' => new AuthorizeHandler($repository, $policy, $decider),
            'CAPTURE' => new CaptureHandler($repository, $policy),
            'VOID' => new VoidHandler($repository, $policy),
            'REFUND' => new RefundHandler($repository, $policy),
            'SETTLE' => new SettleHandler($repository, $policy),
            'SETTLEMENT' => new SettlementHandler($repository),
            'STATUS' => new StatusHandler($repository),
            'LIST' => new ListHandler($repository),
            'AUDIT' => new AuditHandler(),
            'EXIT' => new ExitHandler(),
            'HELP' => new HelpHandler(),
        ]);

        $tokenizer = new LineTokenizer([
            'HELP' => 1,
            'CREATE' => 5,
            'AUTHORIZE' => 2,
            'CAPTURE' => 2,
            'VOID' => 2,
            'REFUND' => 2,
            'SETTLE' => 2,
            'SETTLEMENT' => 2,
            'STATUS' => 2,
            'LIST' => 1,
            'AUDIT' => 2,
            'EXIT' => 1,
        ]);

        $app = new PaymentSimulationApp(
            $tokenizer,
            new CommandParser(),
            $dispatcher,
            new NdjsonRenderer($pretty),
        );

        return $app->run($reader, $stdout);
    }

    /**
     * @param list<string> $argv
     *
     * @return array{0:bool,1:bool,2:?string}
     */
    private function parseOptions(array $argv): array
    {
        $pretty = false;
        $help = false;
        $file = null;

        $args = $argv;
        array_shift($args);

        foreach ($args as $arg) {
            if ($arg === '--pretty') {
                $pretty = true;
                continue;
            }

            if ($arg === '--help' || $arg === '-h') {
                $help = true;
                continue;
            }

            if ($file !== null) {
                throw new RuntimeException('Usage: php bin/payment-sim [--pretty] [--help|-h] [file]');
            }

            $file = $arg;
        }

        return [$pretty, $help, $file];
    }
}
