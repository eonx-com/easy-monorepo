<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Nai\Parser;

use EonX\EasyBankFiles\Parsing\Nai\Parser\NaiParser;
use EonX\EasyBankFiles\Parsing\Nai\ValueObject\Account;
use EonX\EasyBankFiles\Parsing\Nai\ValueObject\ControlTotalTrait;
use EonX\EasyBankFiles\Parsing\Nai\ValueObject\File;
use EonX\EasyBankFiles\Parsing\Nai\ValueObject\ResultsContext;
use EonX\EasyBankFiles\Parsing\Nai\ValueObject\TransactionDetailCodesTrait;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(NaiParser::class)]
#[CoversClass(ResultsContext::class)]
final class NaiParserTest extends AbstractUnitTestCase
{
    /**
     * Distinct expected values (10001 -> 100.01 vs 10010 -> 100.10) also pin down that two
     * genuinely different control totals never collapse to the same value, which would defeat an
     * equality-based reconciliation check.
     *
     * @see testControlTotalTraitReturnFormattedAmount
     */
    public static function provideControlTotals(): iterable
    {
        yield 'whole dollars' => ['amount' => '10000', 'expected' => 100.00];
        yield 'one cent' => ['amount' => '10001', 'expected' => 100.01];
        yield 'five cents' => ['amount' => '10005', 'expected' => 100.05];
        yield 'nine cents' => ['amount' => '10009', 'expected' => 100.09];
        yield 'ten cents' => ['amount' => '10010', 'expected' => 100.10];
        yield 'ninety-nine cents' => ['amount' => '10099', 'expected' => 100.99];
        yield 'implied cents only' => ['amount' => '1', 'expected' => 0.01];
        yield 'negative' => ['amount' => '-13467', 'expected' => -134.67];
        yield 'negative dollars and cents' => ['amount' => '-10001', 'expected' => -100.01];
        yield 'small negative' => ['amount' => '-99', 'expected' => -0.99];
    }

    public function testBai2FromUSSucceeds(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('fundsTypesCases.BAI'), true);

        self::assertEquals('100', $parser->getTransactions()[0]->getImmediateAvailabilityAmount());
        self::assertEquals('', $parser->getTransactions()[1]->getImmediateAvailabilityAmount());
        self::assertEquals('REMARK=ACCT SERVICE FEE', $parser->getTransactions()[2]->getText());
        self::assertCount(3, $parser->getTransactions());
    }

    /**
     * ControlTotal formats an on-file cents amount into a float, preserving leading-zero cents.
     */
    #[DataProvider('provideControlTotals')]
    public function testControlTotalTraitReturnFormattedAmount(string $amount, float $expected): void
    {
        $trait = new class {
            use ControlTotalTrait;

            public function format(string $amount): float
            {
                return $this->formatAmount($amount);
            }
        };

        self::assertSame($expected, $trait->format($amount));
    }

    public function testParserCanParseBaiFile(): void
    {
        $bai = new NaiParser($this->getSampleFileContents('sample.BAI'));
        $nai = new NaiParser($this->getSampleFileContents('sample.NAI'));

        // Grab NAI accounts numbers
        $naiAccountNumbers = [];
        foreach ($nai->getAccounts() as $account) {
            $naiAccountNumbers[] = $account->getIdentifier()->getCommercialAccountNumber();
        }

        $naiTransactions = $this->getTransactionsForAccounts($nai->getAccounts());
        $baiTransactions = $this->getTransactionsForAccounts($bai->getAccounts(), $naiAccountNumbers);

        /**
         * @var \EonX\EasyBankFiles\Parsing\Nai\ValueObject\Transaction[] $transactions
         */
        foreach ($naiTransactions as $accountNumber => $transactions) {
            $currentBaiTransactions = $baiTransactions[$accountNumber];

            self::assertEquals(\count($transactions), \count($currentBaiTransactions));

            /**
             * @var int $index
             * @var \EonX\EasyBankFiles\Parsing\Nai\ValueObject\Transaction $transaction
             */
            foreach ($transactions as $index => $transaction) {
                $baiTransaction = $currentBaiTransactions[$index];

                // Assert fixed values
                self::assertEquals('0', $transaction->getFundsType());
                self::assertEquals('z', \strtolower((string) $baiTransaction->getFundsType()));

                self::assertEquals($transaction->getAmount(), $baiTransaction->getAmount(), 'mismatch amount');
                self::assertEquals($transaction->getCode(), $baiTransaction->getCode(), 'mismatch code');
                self::assertEquals(
                    $transaction->getReferenceNumber(),
                    $baiTransaction->getReferenceNumber(),
                    'mismatch reference number'
                );
                self::assertEquals($transaction->getText(), $baiTransaction->getText(), 'mismatch text');
                self::assertEquals(
                    $transaction->getTransactionCode(),
                    $baiTransaction->getTransactionCode(),
                    'mismatch transaction code'
                );

                $naiTransactionDetails = $transaction->getTransactionDetails();
                $baiTransactionDetails = $baiTransaction->getTransactionDetails();

                self::assertEquals(
                    $naiTransactionDetails->getDescription(),
                    $baiTransactionDetails->getDescription(),
                    'mismatch details description'
                );
                self::assertEquals(
                    $naiTransactionDetails->getParticulars(),
                    $baiTransactionDetails->getParticulars(),
                    'mismatch details particulars'
                );
                self::assertEquals(
                    $naiTransactionDetails->getType(),
                    $baiTransactionDetails->getType(),
                    'mismatch details type'
                );
                self::assertNull($transaction->getCustomerReferenceNumber());
                self::assertEquals('', $baiTransaction->getCustomerReferenceNumber());
            }
        }
    }

    /**
     * Parser should handle structure errors as expected.
     */
    public function testParserHandleStructureErrorAsExpected(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('structure_errors.NAI'));

        self::assertCount(8, $parser->getErrors());
    }

    public function testParserParsesBaiTransactionWithEmptyFundsType(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('empty_funds_type.BAI'), true);

        self::assertCount(1, $parser->getTransactions());
        self::assertSame('', $parser->getTransactions()[0]->getFundsType());
        self::assertSame('REFERENCE1', $parser->getTransactions()[0]->getReferenceNumber());
        self::assertSame('REFERENCE1', $parser->getTransactions()[0]->getCustomerReferenceNumber());
        self::assertSame('TRANSFER REFERENCE1 FROM CUSTOMER', $parser->getTransactions()[0]->getText());
        self::assertCount(1, $parser->getErrors());
        self::assertSame('16,475,330', $parser->getErrors()[0]->getLine());
    }

    /**
     * Parser should parse sample file successfully.
     */
    public function testParserParsesSuccessfully(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('sample.NAI'));

        self::assertInstanceOf(File::class, $parser->getFile());
        /** @var \EonX\EasyBankFiles\Parsing\Nai\ValueObject\File $file */
        $file = $parser->getFile();
        self::assertSame('BNZA', $file->getHeader()->getReceiverId());
        self::assertCount(1, $parser->getGroups());
        self::assertCount(4, $parser->getAccounts());
        self::assertCount(6, $parser->getTransactions());
        self::assertCount(2, $parser->getErrors());

        $transactions = $parser->getTransactions();

        self::assertSame('NEW MULTI TFRDEBIT 5148       PYMT-ID 00000000 492672', $transactions[5]->getText());
    }

    /**
     * Parser should parse sample file successfully.
     * This tests a file which has slashes in the transaction records.
     */
    public function testParserParsesSuccessfullyWhenFileHasTransactionWithSlashes(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('nab_sample.NAI'));

        self::assertInstanceOf(File::class, $parser->getFile());
        /** @var \EonX\EasyBankFiles\Parsing\Nai\ValueObject\File $file */
        $file = $parser->getFile();
        self::assertSame('BNZA', $file->getHeader()->getReceiverId());
        self::assertCount(1, $parser->getGroups());
        self::assertCount(4, $parser->getAccounts());
        self::assertCount(10, $parser->getTransactions());
        // One error line, 16,475,330/ .. because its missing required fundType
        self::assertCount(1, $parser->getErrors());

        $transactions = $parser->getTransactions();

        $expectedTransactions = [
            [
                'amount' => '64598',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0',
                'text' => 'ABC DEF',
                'transactionCode' => '936',
            ],
            [
                'amount' => '70050',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005607',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '22410',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005712',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '22650',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005820',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '210620',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005924',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '379200',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005956',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '61915',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0005968',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '3300000',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0006100',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '330',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '',
                'text' => '',
                'transactionCode' => '475',
            ],
            [
                'amount' => '104410',
                'code' => '16',
                'fundsType' => '0',
                'referenceNumber' => '0',
                'text' => 'AP8YA0436912      GEDFH            083310',
                'transactionCode' => '501',
            ],
        ];

        $actualTransactions = [];
        foreach ($transactions as $transaction) {
            $actualTransactions[] = [
                'amount' => $transaction->getAmount(),
                'code' => $transaction->getCode(),
                'fundsType' => $transaction->getFundsType(),
                'referenceNumber' => $transaction->getReferenceNumber(),
                'text' => $transaction->getText(),
                'transactionCode' => $transaction->getTransactionCode(),
            ];
        }

        self::assertSame($expectedTransactions, $actualTransactions);
    }

    public function testParserRejectsNaiTransactionWithEmptyFundsType(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('empty_funds_type.BAI'));

        self::assertCount(0, $parser->getTransactions());
        self::assertSame(
            '16,195,10000,,REFERENCE1,REFERENCE1,TRANSFER REFERENCE1 FROM CUSTOMER',
            $parser->getErrors()[0]
                ->getLine()
        );
    }

    /**
     * Transaction codes detail trait should return null if code is invalid.
     *
     * @throws \ReflectionException
     */
    public function testTransactionCodesTraitReturnNullWhenInvalidCode(): void
    {
        $sut = new class {
            use TransactionDetailCodesTrait;
        };

        self::assertNull($sut->getTransactionCodeDetails('invalid'));
    }

    public function testTrickyFile(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('tricky.NAI'));
        $expected = 'STUART SMALL        FRKXMT8BK5          FRKXMT8BK5 Stuart Sm';

        self::assertCount(1, $parser->getTransactions());
        self::assertEquals($expected, $parser->getTransactions()[0]->getText());
    }

    private function getSampleFileContents(string $file): string
    {
        return \file_get_contents(
            \realpath(__DIR__) . '/../../../../../Fixture/Parsing/Nai/' . $file
        ) ?: '';
    }

    /**
     * @param \EonX\EasyBankFiles\Parsing\Nai\ValueObject\Account[] $accounts
     * @param string[]|null $filter The account numbers to filter on
     *
     * @return array<string, \EonX\EasyBankFiles\Parsing\Nai\ValueObject\Transaction[]>
     */
    private function getTransactionsForAccounts(array $accounts, ?array $filter = null): array
    {
        $return = [];
        $filter ??= \array_map(
            static fn(Account $account): string => $account->getIdentifier()
                ->getCommercialAccountNumber(),
            $accounts
        );

        foreach ($accounts as $account) {
            $accountNumber = $account->getIdentifier()
                ->getCommercialAccountNumber();

            if (\in_array($accountNumber, $filter, true) === false) {
                continue;
            }

            $return[$accountNumber] = $account->getTransactions();
        }

        return $return;
    }
}
