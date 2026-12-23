<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Generation\Bpay\Generator;

use EonX\EasyBankFiles\Generation\Bpay\Generator\BpayGenerator;
use EonX\EasyBankFiles\Generation\Bpay\ValueObject\Header;
use EonX\EasyBankFiles\Generation\Bpay\ValueObject\Trailer;
use EonX\EasyBankFiles\Generation\Bpay\ValueObject\Transaction;
use EonX\EasyBankFiles\Generation\Common\Enum\LineBreak;
use EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException;
use EonX\EasyBankFiles\Generation\Common\Exception\ValidationFailedException;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(BpayGenerator::class)]
#[CoversClass(Header::class)]
#[CoversClass(Trailer::class)]
#[CoversClass(Transaction::class)]
final class BpayGeneratorTest extends AbstractUnitTestCase
{
    /**
     * @see testShouldSeparateLinesWithLineBreak
     */
    public static function provideLineBreaks(): iterable
    {
        yield 'Mac' => [
            'lineBreak' => LineBreak::Mac,
            'expectedLineBreak' => "\r",
        ];
        yield 'Unix' => [
            'lineBreak' => LineBreak::Unix,
            'expectedLineBreak' => "\n",
        ];
        yield 'Windows' => [
            'lineBreak' => LineBreak::Windows,
            'expectedLineBreak' => "\r\n",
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

        new BpayGenerator($this->createHeader(), []);
    }

    /**
     * Generated data should be present in the content.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testGeneratedDataShouldBeInTheContent(): void
    {
        $header = $this->createHeader();

        // Create a transaction and set it's values
        $trans1 = $this->createTransaction();
        $trans1
            ->setAttribute('billerCode', '11133')
            ->setAttribute('amount', '200');
        $trans2 = $this->createTransaction();

        $generator = new BpayGenerator($header, [$trans1, $trans2]);

        self::assertStringContainsString($header->getAttributesAsLine(), $generator->getContents());
        self::assertStringContainsString($trans1->getAttributesAsLine(), $generator->getContents());
    }

    /**
     * Generator should throw exception when invalid transaction given.
     *
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    public function testInvalidTransactionException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new BpayGenerator($this->createHeader(), ['invalid'])
            ->setBreakLines(LineBreak::Windows)
            ->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testShouldGenerateFile(): void
    {
        $transactions = [
            $this->createTransaction(),
            $this->createTransaction()
                ->setAttribute('amount', '9999999997400'),
        ];

        $generator = new BpayGenerator($this->createHeader(), $transactions);

        $expectedLines = [
            '185765           CustomerShortName   20171104                                   '
                . '                                                                ',
            '200055667780844551122334459457689335          0000000002599lodgeRef1 lodgeRef2  '
                . '         lodgeRef2                                              ',
            '200055667780844551122334459457689335          9999999997400lodgeRef1 lodgeRef2  '
                . '         lodgeRef2                                              ',
            '900000000029999999999999                                                        '
                . '                                                                ',
            '',
        ];
        self::assertSame(\implode("\r\n", $expectedLines), $generator->getContents());
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[DataProvider('provideLineBreaks')]
    #[Group('Generator-Bpay')]
    public function testShouldSeparateLinesWithLineBreak(LineBreak $lineBreak, string $expectedLineBreak): void
    {
        $generator = new BpayGenerator($this->createHeader(), [$this->createTransaction()]);

        $contents = $generator->setBreakLines($lineBreak)
            ->getContents();

        $expectedLines = [
            '185765           CustomerShortName   20171104                                   '
                . '                                                                ',
            '200055667780844551122334459457689335          0000000002599lodgeRef1 lodgeRef2  '
                . '         lodgeRef2                                              ',
            '900000000010000000002599                                                        '
                . '                                                                ',
            '',
        ];
        self::assertSame(\implode($expectedLineBreak, $expectedLines), $contents);
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testShouldUseGivenTrailer(): void
    {
        $trailer = new Trailer([
            'totalNumberOfPayments' => '7',
            'totalFileValue' => '100',
            'restOfRecord' => 'SOME REST',
        ]);

        $generator = new BpayGenerator($this->createHeader(), [$this->createTransaction()], $trailer);

        $expectedTrailerLine = '900000000070000000000100SOME REST                                               '
            . '                                                                ';
        self::assertStringEndsWith("\r\n" . $expectedTrailerLine . "\r\n", $generator->getContents());
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testShouldValidateHeader(): void
    {
        $header = $this->createHeader();
        $header
            ->setAttribute('customerShortName', 'some~value')
            ->setAttribute('processingDate', '10081Q');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => customerShortName, value => some~value, rule => Alpha]'
            . '[attribute => processingDate, value => 10081Q, rule => Date]'
        );

        new BpayGenerator($header, [$this->createTransaction()])->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testShouldValidateTrailer(): void
    {
        $trailer = new Trailer();
        $trailer
            ->setAttribute('totalFileValue', '1.5')
            ->setAttribute('totalNumberOfPayments', '1.5');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => totalFileValue, value => 1.5, rule => Numeric]'
            . '[attribute => totalNumberOfPayments, value => 1.5, rule => Numeric]'
        );

        new BpayGenerator($this->createHeader(), [$this->createTransaction()], $trailer)->getContents();
    }

    /**
     * @throws \EonX\EasyBankFiles\Generation\Common\Exception\InvalidArgumentException
     */
    #[Group('Generator-Bpay')]
    public function testShouldValidateTransaction(): void
    {
        $transaction = $this->createTransaction();
        $transaction
            ->setAttribute('amount', '1.5')
            ->setAttribute('billerCode', '1.5')
            ->setAttribute('customerReferenceNumber', 'some~value')
            ->setAttribute('paymentAccountBSB', '1.5')
            ->setAttribute('paymentAccountNumber', '1.5');

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage(
            'Validation Errors. [attribute => amount, value => 1.5, rule => Numeric]'
            . '[attribute => billerCode, value => 1.5, rule => Numeric]'
            . '[attribute => customerReferenceNumber, value => some~value, rule => Alpha]'
            . '[attribute => paymentAccountBSB, value => 1.5, rule => Numeric]'
            . '[attribute => paymentAccountNumber, value => 1.5, rule => Numeric]'
        );

        new BpayGenerator($this->createHeader(), [$transaction])->getContents();
    }

    /**
     * Create a Header object.
     */
    protected function createHeader(): Header
    {
        return new Header([
            'batchCustomerId' => '85765',
            'customerShortName' => 'CustomerShortName',
            'processingDate' => '20171104',
        ]);
    }

    /**
     * Create a Transaction object.
     */
    protected function createTransaction(): Transaction
    {
        return new Transaction([
            'billerCode' => '5566778',
            'paymentAccountBSB' => '084455',
            'paymentAccountNumber' => '112233445',
            'customerReferenceNumber' => '9457689335',
            'amount' => '2599',
            'lodgementReference1' => 'lodgeRef1',
            'lodgementReference2' => 'lodgeRef2',
            'lodgementReference3' => 'lodgeRef2',
        ]);
    }
}
