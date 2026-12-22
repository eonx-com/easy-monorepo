<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Nai\ValueObject;

use EonX\EasyBankFiles\Parsing\Nai\ValueObject\ResultsContext;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ResultsContext::class)]
final class ResultsContextTest extends AbstractUnitTestCase
{
    /**
     * Context should return default/empty value when no data set.
     */
    public function testEmptyGettersReturnValueAsExpected(): void
    {
        $context = new ResultsContext([], [], [], [], []);

        self::assertNull($context->getAccount(0));
        self::assertSame([], $context->getAccounts());
        self::assertSame([], $context->getAccountsForGroup(1));
        self::assertSame([], $context->getErrors());
        self::assertNull($context->getFile());
        self::assertNull($context->getGroup(0));
        self::assertSame([], $context->getGroups());
        self::assertSame([], $context->getTransactions());
        self::assertSame([], $context->getTransactionsForAccount(1));
    }

    /**
     * Context should create errors as expected.
     */
    public function testErrorsInRecords(): void
    {
        $accounts = [
            [
                'identifier' => [
                    'line' => '',
                    'line_number' => 1,
                ],
                'group' => 1,
                'trailer' => [
                    'line' => '',
                    'line_number' => 2,
                ],
            ],
            [],
        ];
        $groups = [[]];
        $transactions = [
            [
                'line' => '',
                'line_number' => 2,
            ],
        ];

        $context = new ResultsContext($accounts, [], [], $groups, $transactions);

        self::assertCount(4, $context->getErrors());
    }

    public function testTransactionLineEndsWithSlash(): void
    {
        $transactions = [
            [
                'account' => 1,
                'line' => '16,475,12300,0,1112223/',
                'line_number' => 1,
            ],
        ];

        $context = new ResultsContext([], [], [], [], $transactions);

        self::assertCount(1, $context->getTransactions());
        self::assertSame('1112223', $context->getTransactions()[0]->getReferenceNumber());
        self::assertSame('', $context->getTransactions()[0]->getText());
        self::assertSame([], $context->getErrors());
    }
}
