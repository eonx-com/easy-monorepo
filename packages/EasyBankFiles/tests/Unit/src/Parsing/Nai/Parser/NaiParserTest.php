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

    public function testParserConnectsGroupsAccountsAndTransactions(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        $file = $parser->getFile();
        self::assertInstanceOf(File::class, $file);
        [$firstGroup, $secondGroup] = $parser->getGroups();
        [$firstAccount, $secondAccount, $thirdAccount] = $parser->getAccounts();
        $transactions = $parser->getTransactions();
        self::assertSame([$firstGroup, $secondGroup], $file->getGroups());
        self::assertSame($file, $firstGroup->getFile());
        self::assertSame([$firstAccount, $secondAccount], $firstGroup->getAccounts());
        self::assertSame([$thirdAccount], $secondGroup->getAccounts());
        self::assertSame($firstGroup, $secondAccount->getGroup());
        self::assertSame($secondGroup, $thirdAccount->getGroup());
        self::assertSame([$transactions[0], $transactions[1]], $firstAccount->getTransactions());
        self::assertSame([$transactions[2]], $secondAccount->getTransactions());
        self::assertSame([$transactions[3]], $thirdAccount->getTransactions());
        self::assertSame($firstAccount, $transactions[1]->getAccount());
        self::assertSame($thirdAccount, $transactions[3]->getAccount());
        self::assertSame([], $parser->getErrors());
    }

    /**
     * Parser should handle structure errors as expected.
     */
    public function testParserHandleStructureErrorAsExpected(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('structure_errors.NAI'));

        self::assertCount(8, $parser->getErrors());
    }

    public function testParserParsesAccountSummaryCodes(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        [$account] = $parser->getAccounts();
        $identifier = $account->getIdentifier();
        self::assertSame('111111111', $identifier->getCommercialAccountNumber());
        self::assertSame('AUD', $identifier->getCurrencyCode());
        self::assertSame([
            [
                'amount' => '12345',
                'code' => '015',
                'description' => 'Closing balance',
            ],
            [
                'amount' => '5000',
                'code' => '100',
                'description' => 'Total credits',
            ],
        ], $identifier->getTransactionCodes());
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

    public function testParserParsesControlTotals(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        $file = $parser->getFile();
        self::assertInstanceOf(File::class, $file);
        self::assertSame(238.45, $file->getTrailer()->getFileControlTotalA());
        self::assertSame(-166.44, $file->getTrailer()->getFileControlTotalB());
        self::assertSame('2', $file->getTrailer()->getNumberOfGroups());
        self::assertSame('16', $file->getTrailer()->getNumberOfRecords());
        [$group] = $parser->getGroups();
        $groupTrailer = $group->getTrailer();
        self::assertSame(224.45, $groupTrailer->getGroupControlTotalA());
        self::assertSame(-173.44, $groupTrailer->getGroupControlTotalB());
        self::assertSame('2', $groupTrailer->getNumberOfAccounts());
        [$account] = $parser->getAccounts();
        $accountTrailer = $account->getTrailer();
        self::assertSame(223.45, $accountTrailer->getAccountControlTotalA());
        self::assertSame(-173.45, $accountTrailer->getAccountControlTotalB());
    }

    public function testParserParsesHeaders(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        $file = $parser->getFile();
        self::assertInstanceOf(File::class, $file);
        $fileHeader = $file->getHeader();
        self::assertSame('01', $fileHeader->getCode());
        self::assertSame('SOME-SENDER', $fileHeader->getSenderId());
        self::assertSame('SOME-RECEIVER', $fileHeader->getReceiverId());
        self::assertSame('261222', $fileHeader->getFileCreationDate());
        self::assertSame('0830', $fileHeader->getFileCreationTime());
        self::assertSame('5', $fileHeader->getFileSequenceNumber());
        self::assertSame('80', $fileHeader->getPhysicalRecordLength());
        self::assertSame('10', $fileHeader->getBlockingFactor());
        [$group] = $parser->getGroups();
        $groupHeader = $group->getHeader();
        self::assertSame('02', $groupHeader->getCode());
        self::assertSame('SOME-CUSTOMER', $groupHeader->getUltimateReceiverId());
        self::assertSame('SOME-BANK', $groupHeader->getOriginatorReceiverId());
        self::assertSame('1', $groupHeader->getGroupStatus());
        self::assertSame('261221', $groupHeader->getAsOfDate());
        self::assertSame('2359', $groupHeader->getAsOfTime());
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

    public function testParserParsesTransactionWithDistributedAvailability(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        $transaction = $parser->getTransactions()[2];
        self::assertSame('100', $transaction->getAmount());
        self::assertSame('S', $transaction->getFundsType());
        self::assertSame('50', $transaction->getImmediateAvailabilityAmount());
        self::assertSame('30', $transaction->getOneDayAvailabilityAmount());
        self::assertSame('20', $transaction->getPlusTwoDayAvailabilityAmount());
        self::assertSame('SOME-REF-3', $transaction->getReferenceNumber());
        self::assertSame('SOME THIRD TEXT', $transaction->getText());
        self::assertNull($transaction->getValueDate());
    }

    public function testParserParsesTransactionWithValueDate(): void
    {
        $parser = new NaiParser($this->getSampleFileContents('two_groups.NAI'));

        $transaction = $parser->getTransactions()[1];
        self::assertSame('1', $transaction->getAmount());
        self::assertSame('V', $transaction->getFundsType());
        self::assertSame('261223', $transaction->getValueDate());
        self::assertSame('0900', $transaction->getValueTime());
        self::assertSame('SOME-REF-2', $transaction->getReferenceNumber());
        self::assertSame('SOME SECOND TEXT', $transaction->getText());
        self::assertNull($transaction->getImmediateAvailabilityAmount());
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

    public function testParserSkipsOnlyAccountWithoutTrailer(): void
    {
        $lines = [
            '02,SOME-CUSTOMER,SOME-BANK,1,261222,0800/',
            '03,111111111,AUD,015,100/',
            '03,222222222,AUD,015,200/',
            '49,200,200/',
            '98,200,1,200/',
        ];

        $parser = new NaiParser(\implode(\PHP_EOL, $lines));

        self::assertCount(1, $parser->getAccounts());
        [$account] = $parser->getAccounts();
        self::assertSame('222222222', $account->getIdentifier()->getCommercialAccountNumber());
    }

    public function testParserSkipsOnlyGroupWithoutTrailer(): void
    {
        $lines = [
            '02,SOME-CUSTOMER,SOME-BANK,1,261222,0800/',
            '02,OTHER-CUSTOMER,SOME-BANK,1,261222,0800/',
            '98,200,1,200/',
        ];

        $parser = new NaiParser(\implode(\PHP_EOL, $lines));

        self::assertCount(1, $parser->getGroups());
        [$group] = $parser->getGroups();
        self::assertSame('OTHER-CUSTOMER', $group->getHeader()->getUltimateReceiverId());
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
