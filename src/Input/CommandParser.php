<?php

declare(strict_types=1);

namespace PaymentSim\Input;

use PaymentSim\Application\Command;
use PaymentSim\Application\ParseException;

final class CommandParser
{
    /**
     * @param list<string> $tokens
     */
    public function parse(array $tokens, int $line): Command
    {
        if ($tokens === []) {
            throw new ParseException('PARSE_ERROR', 'Empty command.');
        }

        $name = $tokens[0];

        return match ($name) {
            'HELP' => $this->parseHelp($tokens, $line),
            'CREATE' => $this->parseCreate($tokens, $line),
            'AUTHORIZE' => $this->parseSinglePaymentArg($name, $tokens, $line),
            'CAPTURE' => $this->parseSinglePaymentArg($name, $tokens, $line),
            'VOID' => $this->parseVoid($tokens, $line),
            'REFUND' => $this->parseRefund($tokens, $line),
            'SETTLE' => $this->parseSinglePaymentArg($name, $tokens, $line),
            'SETTLEMENT' => $this->parseSettlement($tokens, $line),
            'STATUS' => $this->parseSinglePaymentArg($name, $tokens, $line),
            'LIST' => $this->parseList($tokens, $line),
            'AUDIT' => $this->parseAudit($tokens, $line),
            'EXIT' => $this->parseExit($tokens, $line),
            default => throw new ParseException('UNKNOWN_COMMAND', sprintf('Unknown command: %s', $name)),
        };
    }

    /**
     * @param list<string> $tokens
     */
    private function parseHelp(array $tokens, int $line): Command
    {
        if (count($tokens) !== 1) {
            throw new ParseException('INVALID_ARGUMENTS', 'HELP takes no arguments.');
        }

        return new Command('HELP', [], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseCreate(array $tokens, int $line): Command
    {
        if (count($tokens) !== 5) {
            throw new ParseException('INVALID_ARGUMENTS', 'CREATE expects: CREATE <payment_id> <amount> <currency> <merchant_id>.');
        }

        [$name, $paymentId, $amount, $currency, $merchantId] = $tokens;
        $this->assertIdentifier($paymentId, 'payment_id');
        $this->assertDecimal($amount, 'amount');
        $this->assertCurrency($currency);
        $this->assertIdentifier($merchantId, 'merchant_id');

        return new Command($name, [
            'payment_id' => $paymentId,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'merchant_id' => $merchantId,
        ], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseSinglePaymentArg(string $name, array $tokens, int $line): Command
    {
        if (count($tokens) !== 2) {
            throw new ParseException('INVALID_ARGUMENTS', sprintf('%s expects: %s <payment_id>.', $name, $name));
        }

        $paymentId = $tokens[1];
        $this->assertIdentifier($paymentId, 'payment_id');

        return new Command($name, ['payment_id' => $paymentId], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseVoid(array $tokens, int $line): Command
    {
        if (count($tokens) < 2 || count($tokens) > 3) {
            throw new ParseException('INVALID_ARGUMENTS', 'VOID expects: VOID <payment_id> [reason_code].');
        }

        $paymentId = $tokens[1];
        $this->assertIdentifier($paymentId, 'payment_id');

        $reason = $tokens[2] ?? null;
        if ($reason !== null) {
            $this->assertIdentifier($reason, 'reason_code');
        }

        return new Command('VOID', [
            'payment_id' => $paymentId,
            'reason_code' => $reason,
        ], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseRefund(array $tokens, int $line): Command
    {
        if (count($tokens) < 2 || count($tokens) > 3) {
            throw new ParseException('INVALID_ARGUMENTS', 'REFUND expects: REFUND <payment_id> [amount].');
        }

        $paymentId = $tokens[1];
        $this->assertIdentifier($paymentId, 'payment_id');

        $amount = $tokens[2] ?? null;
        if ($amount !== null) {
            $this->assertDecimal($amount, 'amount');
        }

        return new Command('REFUND', [
            'payment_id' => $paymentId,
            'amount' => $amount,
        ], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseSettlement(array $tokens, int $line): Command
    {
        if (count($tokens) !== 2) {
            throw new ParseException('INVALID_ARGUMENTS', 'SETTLEMENT expects: SETTLEMENT <batch_id>.');
        }

        $batchId = $tokens[1];
        $this->assertIdentifier($batchId, 'batch_id');

        return new Command('SETTLEMENT', ['batch_id' => $batchId], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseList(array $tokens, int $line): Command
    {
        if (count($tokens) !== 1) {
            throw new ParseException('INVALID_ARGUMENTS', 'LIST takes no arguments.');
        }

        return new Command('LIST', [], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseAudit(array $tokens, int $line): Command
    {
        if (count($tokens) !== 2) {
            throw new ParseException('INVALID_ARGUMENTS', 'AUDIT expects: AUDIT <payment_id>.');
        }

        $paymentId = $tokens[1];
        $this->assertIdentifier($paymentId, 'payment_id');

        return new Command('AUDIT', [
            'payment_id' => $paymentId,
        ], $line);
    }

    /**
     * @param list<string> $tokens
     */
    private function parseExit(array $tokens, int $line): Command
    {
        if (count($tokens) !== 1) {
            throw new ParseException('INVALID_ARGUMENTS', 'EXIT takes no arguments.');
        }

        return new Command('EXIT', [], $line);
    }

    private function assertIdentifier(string $value, string $field): void
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            throw new ParseException('INVALID_ARGUMENTS', sprintf('Invalid %s format.', $field));
        }
    }

    private function assertCurrency(string $currency): void
    {
        if (!preg_match('/^[A-Za-z]{3}$/', $currency)) {
            throw new ParseException('INVALID_ARGUMENTS', 'Invalid currency format.');
        }
    }

    private function assertDecimal(string $value, string $field): void
    {
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new ParseException('INVALID_ARGUMENTS', sprintf('Invalid %s format.', $field));
        }
    }
}
