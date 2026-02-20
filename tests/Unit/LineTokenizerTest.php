<?php

declare(strict_types=1);

namespace PaymentSim\Tests\Unit;

use PaymentSim\Input\LineTokenizer;
use PHPUnit\Framework\TestCase;

final class LineTokenizerTest extends TestCase
{
    public function testHashAtLineStartIsNotComment(): void
    {
        $tokenizer = $this->tokenizer();

        self::assertSame(['#', 'CREATE', 'P1002', '10.00', 'MYR', 'M01'], $tokenizer->tokenize('# CREATE P1002 10.00 MYR M01'));
    }

    public function testAuthorizeInlineCommentAfterRequiredTokens(): void
    {
        $tokenizer = $this->tokenizer();

        self::assertSame(['AUTHORIZE', 'P1001'], $tokenizer->tokenize('AUTHORIZE P1001 # retry'));
    }

    public function testCreateInlineCommentAfterThirdTokenBoundary(): void
    {
        $tokenizer = $this->tokenizer();

        self::assertSame(['CREATE', 'P1001', '10.00', 'MYR', 'M01'], $tokenizer->tokenize('CREATE P1001 10.00 MYR M01 # test'));
    }

    private function tokenizer(): LineTokenizer
    {
        return new LineTokenizer([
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
    }
}
