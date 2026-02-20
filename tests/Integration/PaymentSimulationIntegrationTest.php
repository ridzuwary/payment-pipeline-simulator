<?php

declare(strict_types=1);

namespace PaymentSim\Tests\Integration;

use PaymentSim\Application\CliKernel;
use PHPUnit\Framework\TestCase;

final class PaymentSimulationIntegrationTest extends TestCase
{
    public function testCreateAuthorizeCaptureSettleStatusFlow(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P1001 10.00 MYR M01
AUTHORIZE P1001
CAPTURE P1001
SETTLE P1001
STATUS P1001
TXT);

        self::assertSame('ok', $results[0]['type']);
        self::assertSame('INITIATED', $results[0]['state']);
        self::assertSame('AUTHORIZED', $results[1]['state']);
        self::assertSame('CAPTURED', $results[2]['state']);
        self::assertSame('SETTLED', $results[3]['state']);
        self::assertSame('status', $results[4]['type']);
        self::assertSame('SETTLED', $results[4]['state']);
    }

    public function testCreateAuthorizeVoidFlow(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P1002 12.34 MYR M01
AUTHORIZE P1002
VOID P1002 USER_REQUEST
TXT);

        self::assertSame('VOIDED', $results[2]['state']);
        self::assertSame('USER_REQUEST', $results[2]['reason']);
    }

    public function testCreateAuthorizeCaptureRefundFlow(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P1003 20.00 MYR M01
AUTHORIZE P1003
CAPTURE P1003
REFUND P1003 5.00
TXT);

        self::assertSame('REFUNDED', $results[3]['state']);
        self::assertSame('5.00', $results[3]['amount']);
    }

    public function testInvalidTransitions(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P2001 15.00 MYR M01
REFUND P2001
CAPTURE P2001
AUTHORIZE P2001
CAPTURE P2001
VOID P2001
TXT);

        self::assertSame('error', $results[1]['type']);
        self::assertSame('INVALID_TRANSITION', $results[1]['reason']);
        self::assertSame('error', $results[2]['type']);
        self::assertSame('INVALID_TRANSITION', $results[2]['reason']);
        self::assertSame('ok', $results[3]['type']);
        self::assertSame('ok', $results[4]['type']);
        self::assertSame('error', $results[5]['type']);
        self::assertSame('INVALID_TRANSITION', $results[5]['reason']);
    }

    public function testIdempotencyRules(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P3001 10.00 MYR M01
CREATE P3001 10.00 MYR M01
AUTHORIZE P3001
CAPTURE P3001
SETTLE P3001
SETTLE P3001
TXT);

        self::assertSame('ok', $results[1]['type']);
        self::assertSame('INITIATED', $results[1]['state']);
        self::assertSame('ok', $results[5]['type']);
        self::assertSame('SETTLED', $results[5]['state']);
    }

    public function testCreateConflictMarksExistingPaymentFailed(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P3002 10.00 MYR M01
CREATE P3002 11.00 MYR M01
STATUS P3002
TXT);

        self::assertSame('error', $results[1]['type']);
        self::assertSame('CREATE_CONFLICT', $results[1]['reason']);
        self::assertSame('FAILED', $results[2]['state']);
        self::assertSame('CREATE_CONFLICT', $results[2]['reason']);
    }

    public function testCreateIsIdempotentAcrossEquivalentDecimalFormats(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P7001 10 MYR M1
CREATE P7001 10.0 MYR M1
CREATE P7001 10.00 MYR M1
STATUS P7001
TXT);

        self::assertSame('ok', $results[0]['type']);
        self::assertSame('ok', $results[1]['type']);
        self::assertSame('ok', $results[2]['type']);
        self::assertSame('status', $results[3]['type']);
        self::assertSame('10.00', $results[3]['amount']);
        self::assertSame('INITIATED', $results[3]['state']);
    }

    public function testTokenizerCommentBehavior(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P1001 10.00 MYR M01 # test
# CREATE P1002 10.00 MYR M01
AUTHORIZE P1001 # retry
CREATE P1004 #10.00 MYR M01
TXT);

        self::assertSame('ok', $results[0]['type']);
        self::assertSame('error', $results[1]['type']);
        self::assertSame('UNKNOWN_COMMAND', $results[1]['reason']);
        self::assertSame('ok', $results[2]['type']);
        self::assertSame('AUTHORIZED', $results[2]['state']);
        self::assertSame('error', $results[3]['type']);
        self::assertSame('INVALID_ARGUMENTS', $results[3]['reason']);
    }

    public function testReviewDeciderThresholdAndMerchantList(): void
    {
        putenv('REVIEW_AMOUNT_THRESHOLD=100.00');
        putenv('REVIEW_MERCHANTS=MVIP');

        try {
            $results = $this->runCli(<<<'TXT'
CREATE P4001 100.00 MYR M01
AUTHORIZE P4001
CREATE P4002 1.00 MYR MVIP
AUTHORIZE P4002
TXT);
        } finally {
            putenv('REVIEW_AMOUNT_THRESHOLD');
            putenv('REVIEW_MERCHANTS');
        }

        self::assertSame('PRE_SETTLEMENT_REVIEW', $results[1]['state']);
        self::assertSame('PRE_SETTLEMENT_REVIEW', $results[3]['state']);
    }

    public function testFileInputAndExitStopsProcessing(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'pay-sim-');
        self::assertNotFalse($file);

        file_put_contents($file, "LIST\nEXIT\nLIST\n");

        $stdin = fopen('php://temp', 'rb+');
        $stdout = fopen('php://temp', 'wb+');
        self::assertIsResource($stdin);
        self::assertIsResource($stdout);

        try {
            $exitCode = (new CliKernel())->run(['bin/payment-sim', $file], $stdin, $stdout);
            rewind($stdout);
            $lines = array_values(array_filter(explode("\n", trim((string) stream_get_contents($stdout))), static fn(string $line): bool => $line !== ''));
        } finally {
            fclose($stdin);
            fclose($stdout);
            unlink($file);
        }

        self::assertSame(0, $exitCode);
        self::assertCount(2, $lines);
        self::assertSame('list', json_decode($lines[0], true, 512, JSON_THROW_ON_ERROR)['type']);
        self::assertSame('exit', json_decode($lines[1], true, 512, JSON_THROW_ON_ERROR)['type']);
    }

    public function testHelpCommandInInputStreamReturnsHelpType(): void
    {
        $results = $this->runCli("HELP\n");

        self::assertCount(1, $results);
        self::assertSame('help', $results[0]['type']);
        self::assertArrayHasKey('commands', $results[0]);
        self::assertArrayHasKey('usage', $results[0]);
        self::assertArrayHasKey('message', $results[0]);
        self::assertArrayHasKey('line', $results[0]);
    }

    public function testCliHelpFlagOutputsSingleHelpObjectAndExitsZero(): void
    {
        $stdin = fopen('php://temp', 'rb+');
        $stdout = fopen('php://temp', 'wb+');
        self::assertIsResource($stdin);
        self::assertIsResource($stdout);

        try {
            $exitCode = (new CliKernel())->run(['bin/payment-sim', '--help'], $stdin, $stdout);
            rewind($stdout);
            $raw = trim((string) stream_get_contents($stdout));
        } finally {
            fclose($stdin);
            fclose($stdout);
        }

        self::assertSame(0, $exitCode);
        $lines = array_values(array_filter(explode("\n", $raw), static fn(string $line): bool => $line !== ''));
        self::assertCount(1, $lines);

        $decoded = json_decode($lines[0], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('help', $decoded['type']);
    }

    public function testPrettyModeIsWhitespaceOnlyAndPreservesSemantics(): void
    {
        $input = <<<TXT
CREATE P8801 10.00 MYR M1
AUTHORIZE P8801
STATUS P8801
TXT;

        $compact = $this->runCliWithArgv(['bin/payment-sim'], $input);
        $pretty = $this->runCliWithArgv(['bin/payment-sim', '--pretty'], $input);

        self::assertSame($compact, $pretty);
    }

    public function testAuditRejectsExtraArguments(): void
    {
        $results = $this->runCli("AUDIT P1001 NOTE\n");

        self::assertCount(1, $results);
        self::assertSame('error', $results[0]['type']);
        self::assertSame('INVALID_ARGUMENTS', $results[0]['reason']);
        self::assertArrayHasKey('message', $results[0]);
        self::assertArrayHasKey('line', $results[0]);
    }

    public function testCreateRejectsZeroAmount(): void
    {
        $results = $this->runCli("CREATE P1 0.00 MYR M1\n");

        self::assertCount(1, $results);
        self::assertSame('error', $results[0]['type']);
        self::assertSame('INVALID_ARGUMENTS', $results[0]['reason']);
    }

    public function testCreateRejectsNormalizedZeroAmount(): void
    {
        $results = $this->runCli("CREATE P1 00.0 MYR M1\n");

        self::assertCount(1, $results);
        self::assertSame('error', $results[0]['type']);
        self::assertSame('INVALID_ARGUMENTS', $results[0]['reason']);
    }

    public function testListIsDeterministicInInsertionOrder(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE PZ 1.00 MYR M1
CREATE PA 2.00 MYR M1
LIST
TXT);

        self::assertSame('list', $results[2]['type']);
        self::assertSame('PZ', $results[2]['items'][0]['payment_id']);
        self::assertSame('PA', $results[2]['items'][1]['payment_id']);
    }

    public function testBlankLineEmitsSingleParseError(): void
    {
        $results = $this->runCli("\n");

        self::assertCount(1, $results);
        self::assertSame('error', $results[0]['type']);
        self::assertSame('PARSE_ERROR', $results[0]['reason']);
        self::assertArrayHasKey('message', $results[0]);
        self::assertArrayHasKey('line', $results[0]);
    }

    public function testStatusIncludesStableMinimumKeys(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P9001 10.00 MYR M1
STATUS P9001
TXT);

        self::assertSame('status', $results[1]['type']);
        self::assertArrayHasKey('line', $results[1]);
        self::assertArrayHasKey('message', $results[1]);
        self::assertArrayHasKey('payment_id', $results[1]);
        self::assertArrayHasKey('state', $results[1]);
        self::assertArrayHasKey('amount', $results[1]);
        self::assertArrayHasKey('currency', $results[1]);
        self::assertArrayHasKey('merchant_id', $results[1]);
    }

    public function testListIncludesStableMinimumKeys(): void
    {
        $results = $this->runCli(<<<'TXT'
CREATE P9101 1.00 MYR M1
LIST
TXT);

        self::assertSame('list', $results[1]['type']);
        self::assertArrayHasKey('line', $results[1]);
        self::assertArrayHasKey('message', $results[1]);
        self::assertArrayHasKey('items', $results[1]);
        self::assertArrayHasKey('count', $results[1]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function runCli(string $input): array
    {
        return $this->runCliWithArgv(['bin/payment-sim'], $input);
    }

    /**
     * @param list<string> $argv
     *
     * @return list<array<string,mixed>>
     */
    private function runCliWithArgv(array $argv, string $input): array
    {
        $stdin = fopen('php://temp', 'rb+');
        $stdout = fopen('php://temp', 'wb+');
        self::assertIsResource($stdin);
        self::assertIsResource($stdout);

        fwrite($stdin, $input);
        rewind($stdin);

        try {
            $exitCode = (new CliKernel())->run($argv, $stdin, $stdout);
            self::assertSame(0, $exitCode);
            rewind($stdout);
            $raw = (string) stream_get_contents($stdout);
        } finally {
            fclose($stdin);
            fclose($stdout);
        }

        return $this->decodeJsonObjects($raw);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function decodeJsonObjects(string $raw): array
    {
        $objects = [];
        $length = strlen($raw);
        $buffer = '';
        $depth = 0;
        $inString = false;
        $escaping = false;
        $started = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $raw[$i];

            if (!$started) {
                if (ctype_space($char)) {
                    continue;
                }

                $started = true;
            }

            $buffer .= $char;

            if ($inString) {
                if ($escaping) {
                    $escaping = false;
                    continue;
                }

                if ($char === '\\') {
                    $escaping = true;
                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
                continue;
            }

            if ($char === '{' || $char === '[') {
                $depth++;
                continue;
            }

            if ($char === '}' || $char === ']') {
                $depth--;
                if ($depth === 0) {
                    /** @var array<string,mixed> $decoded */
                    $decoded = json_decode($buffer, true, 512, JSON_THROW_ON_ERROR);
                    $objects[] = $decoded;
                    $buffer = '';
                    $started = false;
                }
            }
        }

        return $objects;
    }
}
