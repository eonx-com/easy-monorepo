<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Brf\Parser;

use EonX\EasyBankFiles\Parsing\Brf\Parser\BrfParser;
use EonX\EasyBankFiles\Parsing\Brf\ValueObject\HeaderRecord;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(BrfParser::class)]
#[CoversClass(HeaderRecord::class)]
final class BrfParserTest extends AbstractUnitTestCase
{
    /**
     * Should return array of DetailRecord classes.
     */
    #[Group('Brf-Parser-Detail-Record')]
    public function testShouldReturnDetailRecord(): void
    {
        $brfParser = new BrfParser($this->getSampleFileContents('sample.BRF'));

        $detailRecords = $brfParser->getDetailRecords();
        self::assertCount(3, $detailRecords);
        $firstDetailRecord = $detailRecords[0];
        self::assertSame('55000', $firstDetailRecord->getAmount());
        self::assertSame('254169', $firstDetailRecord->getBillerCode());
        self::assertSame('4370658181', $firstDetailRecord->getCustomerReferenceNumber());
        self::assertSame('000', $firstDetailRecord->getErrorCorrectionReason());
        self::assertSame('', $firstDetailRecord->getOriginalReferenceNumber());
        self::assertSame('05', $firstDetailRecord->getPaymentInstructionType());
        self::assertSame('062726', $firstDetailRecord->getPaymentTime());
        self::assertSame('CBA201605260146337726', $firstDetailRecord->getTransactionReferenceNumber());
        self::assertSame('20160526', $firstDetailRecord->getPaymentDate());
        self::assertSame('20160526', $firstDetailRecord->getSettlementDate());
        self::assertSame('', $firstDetailRecord->getFiller());
    }

    #[Group('Brf-Parser-Detail-Record')]
    public function testShouldReturnDetailRecordWithAllFieldsFilled(): void
    {
        $line = '50' . '1234567891' . 'SOME-CUSTOMER-REF-01' . '05' . 'SOME-TRANSACTION-REF1' . 'SOME-ORIGINAL-REF-001'
            . '123' . '456789123456' . '20261222' . '123456' . '20261223' . \str_pad('SOME-FILLER', 106, 'F');

        $brfParser = new BrfParser($line);

        [$detailRecord] = $brfParser->getDetailRecords();
        self::assertSame('1234567891', $detailRecord->getBillerCode());
        self::assertSame('SOME-CUSTOMER-REF-01', $detailRecord->getCustomerReferenceNumber());
        self::assertSame('05', $detailRecord->getPaymentInstructionType());
        self::assertSame('SOME-TRANSACTION-REF1', $detailRecord->getTransactionReferenceNumber());
        self::assertSame('SOME-ORIGINAL-REF-001', $detailRecord->getOriginalReferenceNumber());
        self::assertSame('123', $detailRecord->getErrorCorrectionReason());
        self::assertSame('456789123456', $detailRecord->getAmount());
        self::assertSame('20261222', $detailRecord->getPaymentDate());
        self::assertSame('123456', $detailRecord->getPaymentTime());
        self::assertSame('20261223', $detailRecord->getSettlementDate());
        self::assertSame(\str_pad('SOME-FILLER', 106, 'F'), $detailRecord->getFiller());
    }

    /**
     * Should return error from the content.
     */
    #[Group('Brf-Parser-Error')]
    public function testShouldReturnErrors(): void
    {
        $invalidLine = 'invalid';

        $brfParser = new BrfParser($invalidLine);

        $firstError = $brfParser->getErrors()[0];
        self::assertSame(1, $firstError->getLineNumber());
        self::assertSame($invalidLine, $firstError->getLine());
    }

    /**
     * Should return Header object.
     */
    #[Group('Brf-Parser-Header')]
    public function testShouldReturnHeaderRecord(): void
    {
        $brfParser = new BrfParser($this->getSampleFileContents('sample.BRF'));

        $headerRecord = $brfParser->getHeaderRecord();
        self::assertSame('254169', $headerRecord->getBillerCode());
        self::assertSame('739827524', $headerRecord->getBillerCreditAccount());
        self::assertSame('083170', $headerRecord->getBillerCreditBSB());
        self::assertSame('REAL ESTATE CLOUD', $headerRecord->getBillerShortName());
        self::assertSame('20160526', $headerRecord->getFileCreationDate());
        self::assertSame('203541', $headerRecord->getFileCreationTime());
        self::assertSame('', $headerRecord->getFiller());
    }

    #[Group('Brf-Parser-Header')]
    public function testShouldReturnHeaderRecordWithAllFieldsFilled(): void
    {
        $line = '00' . '1234567891' . 'SOME-BILLER-NAME-001' . '123456' . '987654321' . '20261222' . '123456'
            . \str_pad('SOME-FILLER', 158, 'F');

        $brfParser = new BrfParser($line);

        $headerRecord = $brfParser->getHeaderRecord();
        self::assertSame('1234567891', $headerRecord->getBillerCode());
        self::assertSame('SOME-BILLER-NAME-001', $headerRecord->getBillerShortName());
        self::assertSame('123456', $headerRecord->getBillerCreditBSB());
        self::assertSame('987654321', $headerRecord->getBillerCreditAccount());
        self::assertSame('20261222', $headerRecord->getFileCreationDate());
        self::assertSame('123456', $headerRecord->getFileCreationTime());
        self::assertSame(\str_pad('SOME-FILLER', 158, 'F'), $headerRecord->getFiller());
    }

    /**
     * Should return trailer from the content.
     */
    #[Group('Brf-Parser-Trailer')]
    public function testShouldReturnTrailerRecord(): void
    {
        $brfParser = new BrfParser($this->getSampleFileContents('sample.BRF'));

        $trailerRecord = $brfParser->getTrailerRecord();
        self::assertSame('254169', $trailerRecord->getBillerCode());
        self::assertSame('', $trailerRecord->getFiller());
        self::assertSame([
            'amount' => '0',
            'type' => 'credit',
        ], $trailerRecord->getAmountOfErrorCorrections());
        self::assertSame([
            'amount' => '116025',
            'type' => 'debit',
        ], $trailerRecord->getAmountOfPayments());
        self::assertSame([
            'amount' => '0',
            'type' => 'credit',
        ], $trailerRecord->getAmountOfReversals());
        self::assertSame([
            'amount' => '0',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfErrorCorrections());
        self::assertSame([
            'amount' => '2',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfPayments());
        self::assertSame([
            'amount' => '0',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfReversals());
        self::assertSame([
            'amount' => '115000',
            'type' => 'credit',
        ], $trailerRecord->getSettlementAmount());
    }

    #[Group('Brf-Parser-Trailer')]
    public function testShouldReturnTrailerRecordWithAllFieldsFilled(): void
    {
        $line = '99' . '1234567891' . '11121314A' . '15161718192021B' . '22232425C' . '26272829303132D' . '33343536E'
            . '37383940414243F' . '44454647484950G' . \str_pad('SOME-FILLER', 120, 'F');

        $brfParser = new BrfParser($line);

        $trailerRecord = $brfParser->getTrailerRecord();
        self::assertSame('1234567891', $trailerRecord->getBillerCode());
        self::assertSame(\str_pad('SOME-FILLER', 120, 'F'), $trailerRecord->getFiller());
        self::assertSame([
            'amount' => '111213141',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfPayments());
        self::assertSame([
            'amount' => '151617181920212',
            'type' => 'credit',
        ], $trailerRecord->getAmountOfPayments());
        self::assertSame([
            'amount' => '222324253',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfErrorCorrections());
        self::assertSame([
            'amount' => '262728293031324',
            'type' => 'credit',
        ], $trailerRecord->getAmountOfErrorCorrections());
        self::assertSame([
            'amount' => '333435365',
            'type' => 'credit',
        ], $trailerRecord->getNumberOfReversals());
        self::assertSame([
            'amount' => '373839404142436',
            'type' => 'credit',
        ], $trailerRecord->getAmountOfReversals());
        self::assertSame([
            'amount' => '444546474849507',
            'type' => 'credit',
        ], $trailerRecord->getSettlementAmount());
    }

    private function getSampleFileContents(string $file): string
    {
        return \file_get_contents(
            \realpath(__DIR__) . '/../../../../../Fixture/Parsing/Brf/' . $file
        ) ?: '';
    }
}
