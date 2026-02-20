<?php

declare(strict_types=1);

namespace PaymentSim\Tests\Unit;

use PaymentSim\Application\HelpPayloadFactory;
use PHPUnit\Framework\TestCase;

final class HelpPayloadFactoryTest extends TestCase
{
    public function testCommandsSnapshotIsStable(): void
    {
        self::assertSame([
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
        ], HelpPayloadFactory::commands());
    }
}
