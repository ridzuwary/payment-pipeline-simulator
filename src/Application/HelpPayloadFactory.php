<?php

declare(strict_types=1);

namespace PaymentSim\Application;

final class HelpPayloadFactory
{
    /**
     * @return list<array{name:string,syntax:string}>
     */
    public static function commands(): array
    {
        return [
            ['name' => 'HELP', 'syntax' => 'HELP'],
            ['name' => 'CREATE', 'syntax' => 'CREATE <payment_id> <amount> <currency> <merchant_id>'],
            ['name' => 'AUTHORIZE', 'syntax' => 'AUTHORIZE <payment_id>'],
            ['name' => 'CAPTURE', 'syntax' => 'CAPTURE <payment_id>'],
            ['name' => 'VOID', 'syntax' => 'VOID <payment_id> [reason_code]'],
            ['name' => 'REFUND', 'syntax' => 'REFUND <payment_id> [amount]'],
            ['name' => 'SETTLE', 'syntax' => 'SETTLE <payment_id>'],
            ['name' => 'SETTLEMENT', 'syntax' => 'SETTLEMENT <batch_id>'],
            ['name' => 'STATUS', 'syntax' => 'STATUS <payment_id>'],
            ['name' => 'LIST', 'syntax' => 'LIST'],
            ['name' => 'AUDIT', 'syntax' => 'AUDIT <payment_id>'],
            ['name' => 'EXIT', 'syntax' => 'EXIT'],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function payload(int $line): array
    {
        return [
            'type' => 'help',
            'line' => $line,
            'message' => 'Payment Pipeline Simulation help.',
            'usage' => 'php bin/payment-sim [--pretty] [--help|-h] [file]',
            'commands' => self::commands(),
            'inline_comment_rule' => '# is comment only when it appears after the third token boundary or after required tokens for that command; otherwise # is normal text.',
            'review_config' => [
                'REVIEW_AMOUNT_THRESHOLD' => 'default 1000.00',
                'REVIEW_MERCHANTS' => 'default empty comma-separated list',
            ],
            'notes' => [
                'All data is in-memory for a single run only.',
                'Output is deterministic NDJSON for identical input.',
            ],
        ];
    }
}
