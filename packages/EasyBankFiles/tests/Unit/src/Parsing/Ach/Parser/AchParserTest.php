<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Parsing\Ach\Parser;

use EonX\EasyBankFiles\Parsing\Ach\Parser\AchParser;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\Addenda;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\Batch;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\BatchControl;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\BatchHeader;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\EntryDetail;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\FileControl;
use EonX\EasyBankFiles\Parsing\Ach\ValueObject\FileHeader;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AchParser::class)]
#[CoversClass(Addenda::class)]
#[CoversClass(Batch::class)]
#[CoversClass(BatchControl::class)]
#[CoversClass(BatchHeader::class)]
#[CoversClass(EntryDetail::class)]
#[CoversClass(FileControl::class)]
#[CoversClass(FileHeader::class)]
final class AchParserTest extends AbstractUnitTestCase
{
    public function testParsesBatchRecords(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_two_batches.txt'));

        $batches = $parser->getBatches();
        self::assertCount(2, $batches);
        $batchHeader = $batches[0]->getHeader();
        self::assertSame('5', $batchHeader->getCode());
        self::assertSame('200', $batchHeader->getServiceClassCode());
        self::assertSame('SOME COMPANY    ', $batchHeader->getCompanyName());
        self::assertSame('SOME DISCRETIONARY  ', $batchHeader->getCompanyDiscretionaryData());
        self::assertSame('1234567890', $batchHeader->getCompanyIdentification());
        self::assertSame('CCD', $batchHeader->getStandardEntryClassCode());
        self::assertSame('PAYMENTS  ', $batchHeader->getCompanyEntryDescription());
        self::assertSame('261222', $batchHeader->getCompanyDescriptiveDate());
        self::assertSame('261223', $batchHeader->getEffectiveEntryDate());
        self::assertSame('357', $batchHeader->getSettlementDate());
        self::assertSame('1', $batchHeader->getOriginatorStatusCode());
        self::assertSame('87654321', $batchHeader->getOriginatingDfiIdentification());
        self::assertSame('0000001', $batchHeader->getBatchNumber());
        $batchControl = $batches[0]->getControl();
        self::assertSame('8', $batchControl->getCode());
        self::assertSame('200', $batchControl->getServiceClassCode());
        self::assertSame('000004', $batchControl->getEntryAddendaCount());
        self::assertSame('0044446666', $batchControl->getEntryHash());
        self::assertSame('000000000001', $batchControl->getTotalDebitAmount());
        self::assertSame('000000012345', $batchControl->getTotalCreditAmount());
        self::assertSame('1234567890', $batchControl->getCompanyIdentification());
        self::assertSame('SOME-AUTH-CODE     ', $batchControl->getMessageAuthenticationCode());
        self::assertSame('RESERV', $batchControl->getReserved());
        self::assertSame('87654321', $batchControl->getOriginatingDfiIdentification());
        self::assertSame('0000001', $batchControl->getBatchNumber());
        self::assertSame('OTHER COMPANY   ', $batches[1]->getHeader()->getCompanyName());
        self::assertSame('009999999999', $batches[1]->getControl()->getTotalCreditAmount());
    }

    public function testParsesEntryDetailRecords(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_two_batches.txt'));

        $entryDetailRecords = $parser->getEntryDetailRecords();
        self::assertCount(3, $entryDetailRecords);
        $firstEntryDetail = $entryDetailRecords[0];
        self::assertSame('6', $firstEntryDetail->getCode());
        self::assertSame('22', $firstEntryDetail->getTransactionCode());
        self::assertSame('11112222', $firstEntryDetail->getReceivingDfiId());
        self::assertSame('3', $firstEntryDetail->getCheckDigit());
        self::assertSame('100200300        ', $firstEntryDetail->getDfiAccountNumber());
        self::assertSame('0000012345', $firstEntryDetail->getDollarAmount());
        self::assertSame('SOME-ID-1      ', $firstEntryDetail->getIdentificationNumber());
        self::assertSame('SOME FIRST RECEIVER   ', $firstEntryDetail->getIndividualOrReceivingCompanyName());
        self::assertSame('AB', $firstEntryDetail->getDiscretionaryData());
        self::assertSame('1', $firstEntryDetail->getAddendaRecordIndicator());
        self::assertSame('876543210000001', $firstEntryDetail->getTraceNumber());
        $addendaRecords = $firstEntryDetail->getAddendaRecords();
        self::assertCount(2, $addendaRecords);
        self::assertSame('7', $addendaRecords[0]->getCode());
        self::assertSame('05', $addendaRecords[0]->getAddendaTypeCode());
        self::assertSame(\str_pad('SOME PAYMENT INFORMATION', 80), $addendaRecords[0]->getPaymentRelatedInformation());
        self::assertSame('0001', $addendaRecords[0]->getAddendaSequenceNumber());
        self::assertSame('0000001', $addendaRecords[0]->getEntryDetailSequenceNumber());
        self::assertSame('0002', $addendaRecords[1]->getAddendaSequenceNumber());
        self::assertSame('0000000001', $entryDetailRecords[1]->getDollarAmount());
        self::assertSame([], $entryDetailRecords[1]->getAddendaRecords());
        self::assertSame('9999999999', $entryDetailRecords[2]->getDollarAmount());
    }

    public function testParsesFileRecords(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_two_batches.txt'));

        $fileHeader = $parser->getFileHeader();
        self::assertSame('1', $fileHeader->getCode());
        self::assertSame('01', $fileHeader->getPriorityCode());
        self::assertSame(' 123456780', $fileHeader->getImmediateDestination());
        self::assertSame(' 987654320', $fileHeader->getImmediateOrigin());
        self::assertSame('261222', $fileHeader->getFileCreationDate());
        self::assertSame('0830', $fileHeader->getFileCreationTime());
        self::assertSame('A', $fileHeader->getFileIdModifier());
        self::assertSame('094', $fileHeader->getRecordSize());
        self::assertSame('10', $fileHeader->getBlockingFactor());
        self::assertSame('1', $fileHeader->getFormatCode());
        self::assertSame('SOME DESTINATION BANK  ', $fileHeader->getImmediateDestinationName());
        self::assertSame('SOME ORIGIN COMPANY    ', $fileHeader->getImmediateOriginName());
        self::assertSame('SOMEREF1', $fileHeader->getReferenceCode());
        $fileControl = $parser->getFileControl();
        self::assertSame('9', $fileControl->getCode());
        self::assertSame('000002', $fileControl->getBatchCount());
        self::assertSame('000002', $fileControl->getBlockCount());
        self::assertSame('00000005', $fileControl->getEntryAddendaCount());
        self::assertSame('0100003332', $fileControl->getEntryHash());
        self::assertSame('000000000001', $fileControl->getTotalDebitAmount());
        self::assertSame('010000012344', $fileControl->getTotalCreditAmount());
        self::assertSame(\str_pad('SOME-RESERVED', 39, 'R'), $fileControl->getReserved());
    }

    public function testParsesRelationsBetweenBatchesAndEntryDetailRecords(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_two_batches.txt'));

        [$firstBatch, $secondBatch] = $parser->getBatches();
        [$firstEntryDetail, $secondEntryDetail, $thirdEntryDetail] = $parser->getEntryDetailRecords();
        self::assertSame([$firstEntryDetail, $secondEntryDetail], $firstBatch->getEntryDetailRecords());
        self::assertSame([$thirdEntryDetail], $secondBatch->getEntryDetailRecords());
        self::assertSame($firstBatch, $firstEntryDetail->getBatch());
        self::assertSame($firstBatch, $secondEntryDetail->getBatch());
        self::assertSame($secondBatch, $thirdEntryDetail->getBatch());
    }

    public function testParsesRemainingRecordsAfterUnknownRecord(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_two_batches.txt'));

        $errors = $parser->getErrors();
        self::assertCount(1, $errors);
        self::assertSame('4SOME UNKNOWN RECORD', $errors[0]->getLine());
        self::assertSame(8, $errors[0]->getLineNumber());
        self::assertCount(2, $parser->getBatches());
    }

    public function testParsesSuccessfully(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_simpler.txt'));

        self::assertInstanceOf(FileHeader::class, $parser->getFileHeader());
        self::assertInstanceOf(FileControl::class, $parser->getFileControl());
        self::assertCount(1, $parser->getBatches());
        self::assertInstanceOf(Batch::class, $parser->getBatches()[0]);
        self::assertInstanceOf(BatchHeader::class, $parser->getBatches()[0]->getHeader());
        self::assertInstanceOf(BatchControl::class, $parser->getBatches()[0]->getControl());
        self::assertCount(7, $parser->getEntryDetailRecords());
    }

    public function testParsesWithAddendaSuccessfully(): void
    {
        $parser = new AchParser($this->getSampleFileContents('ach_with_addenda.txt'));

        self::assertInstanceOf(FileHeader::class, $parser->getFileHeader());
        self::assertInstanceOf(FileControl::class, $parser->getFileControl());
        self::assertCount(1, $parser->getBatches());
        self::assertCount(1, $parser->getEntryDetailRecords());
    }

    private function getSampleFileContents(string $file): string
    {
        return \file_get_contents(
            \realpath(__DIR__) . '/../../../../../Fixture/Parsing/Ach/' . $file
        ) ?: '';
    }
}
