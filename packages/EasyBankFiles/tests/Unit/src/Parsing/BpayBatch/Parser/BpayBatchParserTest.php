<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\BpayBatch\Parser;

use EonX\EasyBankFiles\Parsing\BpayBatch\Parser\BpayBatchParser;
use EonX\EasyBankFiles\Parsing\BpayBatch\ValueObject\DetailRecord;
use EonX\EasyBankFiles\Parsing\BpayBatch\ValueObject\TrailerRecord;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(BpayBatchParser::class)]
#[CoversClass(DetailRecord::class)]
#[CoversClass(TrailerRecord::class)]
final class BpayBatchParserTest extends AbstractUnitTestCase
{
    /**
     * Should return array of DetailRecord classes.
     */
    #[Group('Batch-Parser-Detail-Record')]
    public function testShouldReturnDetailRecord(): void
    {
        $batchParser = new BpayBatchParser($this->getSampleFileContents('sample.BPB'));

        $detailRecords = $batchParser->getDetailRecords();
        self::assertCount(2, $detailRecords);
        $firstDetailRecordItem = $detailRecords[0];
        self::assertSame('162', $firstDetailRecordItem->getAmount());
        self::assertSame('083170', $firstDetailRecordItem->getAccountBsb());
        self::assertSame('739813974', $firstDetailRecordItem->getAccountNumber());
        self::assertSame('254177', $firstDetailRecordItem->getBillerCode());
        self::assertSame('1444089773', $firstDetailRecordItem->getCustomerReferenceNumber());
        self::assertSame('', $firstDetailRecordItem->getReference1());
        self::assertSame('', $firstDetailRecordItem->getReference2());
        self::assertSame('', $firstDetailRecordItem->getReference3());
        self::assertSame('', $firstDetailRecordItem->getRestOfRecord());
        self::assertSame('0000', $firstDetailRecordItem->getReturnCode());
        self::assertSame('PROCESSED', $firstDetailRecordItem->getReturnCodeDescription());
        self::assertSame('NAB201907175132940001', $firstDetailRecordItem->getTransactionReferenceNumber());
    }

    #[Group('Batch-Parser-Detail-Record')]
    public function testShouldReturnDetailRecordWithAllFieldsFilled(): void
    {
        $line = '2' . '1234567891' . '123456' . '987654321' . 'SOME-CUSTOMER-REF-01' . '1234567890123' . 'SOME-REF-1'
            . 'SOME-LODGEMENT-REF-2' . \str_pad('SOME-REF-3', 50, '3') . '0001' . \str_pad('DECLINED', 50, 'D')
            . 'SOME-TRANSACTION-REF1' . 'REST1';

        $batchParser = new BpayBatchParser($line);

        [$detailRecord] = $batchParser->getDetailRecords();
        self::assertSame('1234567891', $detailRecord->getBillerCode());
        self::assertSame('123456', $detailRecord->getAccountBsb());
        self::assertSame('987654321', $detailRecord->getAccountNumber());
        self::assertSame('SOME-CUSTOMER-REF-01', $detailRecord->getCustomerReferenceNumber());
        self::assertSame('1234567890123', $detailRecord->getAmount());
        self::assertSame('SOME-REF-1', $detailRecord->getReference1());
        self::assertSame('SOME-LODGEMENT-REF-2', $detailRecord->getReference2());
        self::assertSame(\str_pad('SOME-REF-3', 50, '3'), $detailRecord->getReference3());
        self::assertSame('0001', $detailRecord->getReturnCode());
        self::assertSame(\str_pad('DECLINED', 50, 'D'), $detailRecord->getReturnCodeDescription());
        self::assertSame('SOME-TRANSACTION-REF1', $detailRecord->getTransactionReferenceNumber());
        self::assertSame('REST1', $detailRecord->getRestOfRecord());
    }

    /**
     * Should return error from the content.
     */
    #[Group('Batch-Parser-Error')]
    public function testShouldReturnErrors(): void
    {
        $invalidLine = 'invalid';

        $batchParser = new BpayBatchParser($invalidLine);

        $firstError = $batchParser->getErrors()[0];
        self::assertSame(1, $firstError->getLineNumber());
        self::assertSame($invalidLine, $firstError->getLine());
    }

    /**
     * Should return Header record object.
     */
    #[Group('Batch-Parser-Header')]
    public function testShouldReturnHeaderRecord(): void
    {
        $batchParser = new BpayBatchParser($this->getSampleFileContents('sample.BPB'));

        $header = $batchParser->getHeaderRecord();
        self::assertSame('101249', $header->getCustomerId());
        self::assertSame('CustomerShortName', $header->getCustomerShortName());
        self::assertSame('20190717', $header->getDateProcessed());
        self::assertSame('', $header->getRestOfRecord());
    }

    #[Group('Batch-Parser-Header')]
    public function testShouldReturnHeaderRecordWithAllFieldsFilled(): void
    {
        $line = '1' . 'SOME-CUSTOMER-ID' . 'SOME-CUSTOMER-NAME-1' . '20261222' . \str_pad('SOME-REST', 174, 'R');

        $batchParser = new BpayBatchParser($line);

        $header = $batchParser->getHeaderRecord();
        self::assertSame('SOME-CUSTOMER-ID', $header->getCustomerId());
        self::assertSame('SOME-CUSTOMER-NAME-1', $header->getCustomerShortName());
        self::assertSame('20261222', $header->getDateProcessed());
        self::assertSame(\str_pad('SOME-REST', 174, 'R'), $header->getRestOfRecord());
    }

    /**
     * Should return trailer record from the content.
     */
    #[Group('Batch-Parser-Trailer')]
    public function testShouldReturnTrailerRecord(): void
    {
        $batchParser = new BpayBatchParser($this->getSampleFileContents('sample.BPB'));

        $trailer = $batchParser->getTrailerRecord();
        self::assertSame('342', $trailer->getAmountOfApprovals());
        self::assertSame('0', $trailer->getAmountOfDeclines());
        self::assertSame('342', $trailer->getAmountOfPayments());
        self::assertSame('2', $trailer->getNumberOfApprovals());
        self::assertSame('0', $trailer->getNumberOfDeclines());
        self::assertSame('2', $trailer->getNumberOfPayments());
        self::assertSame('', $trailer->getRestOfRecord());
    }

    #[Group('Batch-Parser-Trailer')]
    public function testShouldReturnTrailerRecordWithAllFieldsFilled(): void
    {
        $line = '9' . '1112131415' . '1617181920212' . '2223242526' . '2728293031323' . '3334353637' . '3839404142434'
            . \str_pad('SOME-REST', 149, 'R');

        $batchParser = new BpayBatchParser($line);

        $trailer = $batchParser->getTrailerRecord();
        self::assertSame('1112131415', $trailer->getNumberOfApprovals());
        self::assertSame('1617181920212', $trailer->getAmountOfApprovals());
        self::assertSame('2223242526', $trailer->getNumberOfDeclines());
        self::assertSame('2728293031323', $trailer->getAmountOfDeclines());
        self::assertSame('3334353637', $trailer->getNumberOfPayments());
        self::assertSame('3839404142434', $trailer->getAmountOfPayments());
        self::assertSame(\str_pad('SOME-REST', 149, 'R'), $trailer->getRestOfRecord());
    }

    private function getSampleFileContents(string $file): string
    {
        return \file_get_contents(
            \realpath(__DIR__) . '/../../../../../Fixture/Parsing/BpayBatch/' . $file
        ) ?: '';
    }
}
