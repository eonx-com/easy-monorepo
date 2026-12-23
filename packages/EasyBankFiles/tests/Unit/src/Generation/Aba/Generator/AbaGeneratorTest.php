<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Generation\Aba\Generator;

use EonX\EasyBankFiles\Generation\Aba\Generator\AbaGenerator;
use EonX\EasyBankFiles\Generation\Aba\ValueObject\DescriptiveRecord;
use EonX\EasyBankFiles\Generation\Aba\ValueObject\FileTotalRecord;
use EonX\EasyBankFiles\Generation\Aba\ValueObject\Transaction;
use EonX\EasyBankFiles\Generation\Common\Enum\ValidationRule;
use EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException;
use EonX\EasyBankFiles\Generation\Common\Exception\LengthMismatchesException;
use EonX\EasyBankFiles\Generation\Common\Exception\ValidationFailedException;
use EonX\EasyBankFiles\Generation\Common\Generator\AbstractGenerator;
use EonX\EasyBankFiles\Generation\Common\ValueObject\AbstractObject;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(AbaGenerator::class)]
#[CoversClass(AbstractGenerator::class)]
#[CoversClass(AbstractObject::class)]
#[CoversClass(DescriptiveRecord::class)]
#[CoversClass(FileTotalRecord::class)]
#[CoversClass(Transaction::class)]
#[CoversClass(ValidationFailedException::class)]
final class AbaGeneratorTest extends AbstractUnitTestCase
{
    private const int TRANSACTION_CODE_CREDIT = 50;

    private const int TRANSACTION_CODE_DEBIT = 13;

    /**
     * @see testShouldCalculateFileTotals
     */
    public static function provideTransactionAmounts(): iterable
    {
        yield 'only credits' => [
            'creditAmounts' => ['100', '250'],
            'debitAmounts' => [],
            'expectedTotalLine' => '7999-999            000000035000000003500000000000                        000002'
                . '                                        ',
        ];
        yield 'only debits' => [
            'creditAmounts' => [],
            'debitAmounts' => ['1', '99'],
            'expectedTotalLine' => '7999-999            000000010000000000000000000100                        000002'
                . '                                        ',
        ];
        yield 'more credits than debits' => [
            'creditAmounts' => ['1000'],
            'debitAmounts' => ['1'],
            'expectedTotalLine' => '7999-999            000000099900000010000000000001                        000002'
                . '                                        ',
        ];
        yield 'more debits than credits' => [
            'creditAmounts' => ['1'],
            'debitAmounts' => ['1000'],
            'expectedTotalLine' => '7999-999            000000099900000000010000001000                        000002'
                . '                                        ',
        ];
        yield 'balanced' => [
            'creditAmounts' => ['500', '500'],
            'debitAmounts' => ['1000'],
            'expectedTotalLine' => '7999-999            000000000000000010000000001000                        000003'
                . '                                        ',
        ];
        yield 'maximum amount' => [
            'creditAmounts' => ['9999999999'],
            'debitAmounts' => [],
            'expectedTotalLine' => '7999-999            999999999999999999990000000000                        000001'
                . '                                        ',
        ];
    }

    /**
     * Generator should throw exception when no transactions given.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    public function testEmptyTransactionsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AbaGenerator($this->createDescriptiveRecord(), []);
    }

    /**
     * Generator should throw exception when invalid transaction given.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    public function testInvalidTransactionException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AbaGenerator($this->createDescriptiveRecord(), ['invalid'])->getContents();
    }

    /**
     * @param string[] $creditAmounts
     * @param string[] $debitAmounts
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[DataProvider('provideTransactionAmounts')]
    #[Group('Generator-Aba')]
    public function testShouldCalculateFileTotals(
        array $creditAmounts,
        array $debitAmounts,
        string $expectedTotalLine,
    ): void {
        $transactions = [];
        foreach ($creditAmounts as $amount) {
            $transactions[] = $this->createTransaction()
                ->setAttribute('amount', $amount);
        }
        foreach ($debitAmounts as $amount) {
            $transactions[] = $this->createTransaction(self::TRANSACTION_CODE_DEBIT)
                ->setAttribute('amount', $amount);
        }

        $generator = new AbaGenerator($this->createDescriptiveRecord(), $transactions);

        self::assertStringEndsWith("\r\n" . $expectedTotalLine . "\r\n", $generator->getContents());
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldGenerateFile(): void
    {
        $debitTransaction = new Transaction([
            'bsbNumber' => '111-222',
            'accountNumber' => '123456789',
            'indicator' => 'N',
            'transactionCode' => self::TRANSACTION_CODE_DEBIT,
            'amount' => 1,
            'titleOfAccount' => 'SOME TITLE',
            'lodgementReference' => 'some-reference',
            'traceBsb' => '333-444',
            'traceAccountNumber' => '7654321',
            'nameOfRemitter' => 'SOME REMITTER',
            'amountOfWithholdingTax' => 25,
        ]);

        $generator = new AbaGenerator(
            $this->createDescriptiveRecord(),
            [$this->createTransaction(), $debitTransaction]
        );

        $expectedLines = [
            '0                 01UFI       SOME USER NAME            001234PAYMENTS    100817'
                . '                                        ',
            '1123-456  1234567 500000043452TRUST ME                        some-lodgement-ref'
                . '654-321987654321TEST REMITTER 1600000000',
            '1111-222123456789N130000000001SOME TITLE                      some-reference    '
                . '333-444  7654321SOME REMITTER   00000025',
            '7999-999            000004345100000434520000000001                        000002'
                . '                                        ',
            '',
        ];
        self::assertSame(\implode("\r\n", $expectedLines), $generator->getContents());
    }

    /**
     * Should return contents as string with descriptive record in it.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldReturnContents(): void
    {
        $descriptiveRecord = $this->createDescriptiveRecord();
        $generator = new AbaGenerator($descriptiveRecord, [$this->createTransaction()]);

        self::assertNotEmpty($generator->getContents());
        self::assertStringContainsString($descriptiveRecord->getAttributesAsLine(), $generator->getContents());
    }

    /**
     * Should trow exception if DescriptiveRecord's length is greater than 120.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldThrowExceptionIfDescriptiveRecordLineExceeds(): void
    {
        $this->expectException(LengthMismatchesException::class);

        $descriptiveRecord = $this->createDescriptiveRecord();
        $descriptiveRecord->setAttribute('nameOfUserSupplyingFile', \str_pad('', 41));

        new AbaGenerator($descriptiveRecord, [$this->createTransaction()])->getContents();
    }

    /**
     * Should trow exception if transaction length is greater than 120.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldThrowExceptionIfTransactionLineExceeds(): void
    {
        $this->expectException(LengthMismatchesException::class);

        $transaction = $this->createTransaction();
        $transaction->setAttribute('amount', '00000012555');

        new AbaGenerator($this->createDescriptiveRecord(), [$transaction])->getContents();
    }

    /**
     * Should throw exception if validation fails.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldThrowExceptionIfValidationFails(): void
    {
        $this->expectException(ValidationFailedException::class);

        $descriptiveRecord = $this->createDescriptiveRecord();
        $descriptiveRecord
            ->setAttribute('numberOfUserSupplyingFile', '49262x')
            ->setAttribute('dateToBeProcessed', '10081Q');

        new AbaGenerator($descriptiveRecord, [$this->createTransaction()])->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldThrowExceptionWithEmptyRequiredAttribute(): void
    {
        $transaction = $this->createTransaction();
        $transaction->setAttribute('transactionCode');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => transactionCode, value => , rule => Required]'
        );

        new AbaGenerator($this->createDescriptiveRecord(), [$transaction])->getContents();
    }

    /**
     * Should thrown validation exception if BSB format is invalid.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldThrowValidationExceptionIfWrongBSBFormat(): void
    {
        $expected = [
            'attribute' => 'bsbNumber',
            'value' => '1112333',
            'rule' => ValidationRule::Bsb,
        ];

        $trans = $this->createTransaction();
        // Without '-'
        $trans->setAttribute('bsbNumber', '1112333');

        try {
            new AbaGenerator($this->createDescriptiveRecord(), [$trans])->getContents();
        } /** @noinspection PhpRedundantCatchClauseInspection */ catch (ValidationFailedException $exception) {
            self::assertSame($expected, $exception->getErrors()[0]);
        }

        $this->expectException(ValidationFailedException::class);

        $trans->setAttribute('bsbNumber', '111--33');
        new AbaGenerator($this->createDescriptiveRecord(), [$trans])->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldValidateDescriptiveRecord(): void
    {
        $descriptiveRecord = $this->createDescriptiveRecord();
        $descriptiveRecord
            ->setAttribute('dateToBeProcessed', '10081Q')
            ->setAttribute('descriptionOfEntries', 'some~value')
            ->setAttribute('nameOfUserSupplyingFile', 'some~value')
            ->setAttribute('numberOfUserSupplyingFile', '1.5');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => dateToBeProcessed, value => 10081Q, rule => Date]'
            . '[attribute => descriptionOfEntries, value => some~value, rule => Alpha]'
            . '[attribute => nameOfUserSupplyingFile, value => some~value, rule => Alpha]'
            . '[attribute => numberOfUserSupplyingFile, value => 1.5, rule => Numeric]'
        );

        new AbaGenerator($descriptiveRecord, [$this->createTransaction()])->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldValidateFileTotalRecord(): void
    {
        $fileTotalRecord = $this->createFileTotalRecord();
        $fileTotalRecord
            ->setAttribute('fileUserCountOfRecordsType', '1.5')
            ->setAttribute('fileUserCreditTotalAmount', '1.5')
            ->setAttribute('fileUserDebitTotalAmount', '1.5')
            ->setAttribute('fileUserNetTotalAmount', '1.5');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => fileUserCountOfRecordsType, value => 1.5, rule => Numeric]'
            . '[attribute => fileUserCreditTotalAmount, value => 1.5, rule => Numeric]'
            . '[attribute => fileUserDebitTotalAmount, value => 1.5, rule => Numeric]'
            . '[attribute => fileUserNetTotalAmount, value => 1.5, rule => Numeric]'
        );

        new AbaGenerator(
            $this->createDescriptiveRecord(),
            [$this->createTransaction()],
            $fileTotalRecord
        )->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testShouldValidateTransaction(): void
    {
        $transaction = $this->createTransaction();
        $transaction
            ->setAttribute('accountNumber', 'some~value')
            ->setAttribute('amount', '1.5')
            ->setAttribute('amountOfWithholdingTax', '1.5')
            ->setAttribute('bsbNumber', '123456')
            ->setAttribute('lodgementReference', 'some~value')
            ->setAttribute('nameOfRemitter', 'some~value')
            ->setAttribute('titleOfAccount', 'some~value')
            ->setAttribute('traceAccountNumber', 'some~value')
            ->setAttribute('traceBsb', '123456');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => accountNumber, value => some~value, rule => Alpha]'
            . '[attribute => amount, value => 1.5, rule => Numeric]'
            . '[attribute => amountOfWithholdingTax, value => 1.5, rule => Numeric]'
            . '[attribute => bsbNumber, value => 123456, rule => Bsb]'
            . '[attribute => lodgementReference, value => some~value, rule => Alpha]'
            . '[attribute => nameOfRemitter, value => some~value, rule => Alpha]'
            . '[attribute => titleOfAccount, value => some~value, rule => Alpha]'
            . '[attribute => traceAccountNumber, value => some~value, rule => Alpha]'
            . '[attribute => traceBsb, value => 123456, rule => Bsb]'
        );

        new AbaGenerator($this->createDescriptiveRecord(), [$transaction])->getContents();
    }

    /**
     * Descriptive record, transactions and file total record should be present on the contents.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Aba')]
    public function testValuesShouldBePresentInTheContent(): void
    {
        $transactions = [];
        $descriptiveRecord = $this->createDescriptiveRecord();

        $transactions[] = $this->createTransaction();
        $transactions[] = $this->createTransaction(self::TRANSACTION_CODE_DEBIT);
        /** @var \EonX\EasyBankFiles\Generation\Aba\ValueObject\Transaction $trans */
        $trans = $transactions[0];

        $fileTotalRecord = $this->createFileTotalRecord();

        $generator = new AbaGenerator($descriptiveRecord, $transactions, $fileTotalRecord);

        self::assertStringContainsString($descriptiveRecord->getAttributesAsLine(), $generator->getContents());
        self::assertStringContainsString($trans->getAttributesAsLine(), $generator->getContents());
        self::assertStringContainsString($fileTotalRecord->getAttributesAsLine(), $generator->getContents());
    }

    /**
     * Create a DescriptiveRecord object with default attributes.
     */
    protected function createDescriptiveRecord(): DescriptiveRecord
    {
        return new DescriptiveRecord([
            'reelSequenceNumber' => '01',
            'userFinancialInstitution' => 'UFI',
            'nameOfUserSupplyingFile' => 'SOME USER NAME',
            'numberOfUserSupplyingFile' => 1234,
            'descriptionOfEntries' => 'PAYMENTS',
            'dateToBeProcessed' => '100817',
        ]);
    }

    /**
     * Create File Total Record object with default values.
     */
    protected function createFileTotalRecord(): FileTotalRecord
    {
        return new FileTotalRecord([
            'fileUserNetTotalAmount' => '0',
            'fileUserCreditTotalAmount' => '43452',
            'fileUserDebitTotalAmount' => '43452',
            'fileUserCountOfRecordsType' => '2',
        ]);
    }

    /**
     * Create a Transaction object with default values.
     *
     * @param int|null $transactionCode
     */
    protected function createTransaction(?int $transactionCode = null): Transaction
    {
        return new Transaction([
            'bsbNumber' => '123-456',
            'accountNumber' => '1234567',
            'transactionCode' => $transactionCode ?? self::TRANSACTION_CODE_CREDIT,
            'amount' => '0000043452',
            'titleOfAccount' => 'TRUST ME',
            'lodgementReference' => 'some-lodgement-ref',
            'traceBsb' => '654-321',
            'traceAccountNumber' => '987654321',
            'nameOfRemitter' => 'TEST REMITTER 16',
            'amountOfWithholdingTax' => '00000000',
        ]);
    }
}
