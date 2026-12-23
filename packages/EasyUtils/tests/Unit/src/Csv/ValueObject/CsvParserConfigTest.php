<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Csv\ValueObject;

use EonX\EasyUtils\Csv\ValueObject\CsvParserConfig;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class CsvParserConfigTest extends AbstractUnitTestCase
{
    public function testCreateSucceedsWithAllArguments(): void
    {
        $recordTransformer = static fn(array $record): array => $record;

        $result = CsvParserConfig::create(
            requiredHeaders: ['some-header'],
            groupPrefixes: ['some-prefix'],
            ignoreEmptyRecords: true,
            recordTransformers: [$recordTransformer],
            ignoreEmptyRecordsWithRequiredHeaders: true,
            ignoreHeadersCase: true
        );

        self::assertSame(['some-header'], $result->getRequiredHeaders());
        self::assertTrue($result->hasRequiredHeaders());
        self::assertSame(['some-prefix'], $result->getGroupPrefixes());
        self::assertTrue($result->hasGroupPrefixes());
        self::assertTrue($result->ignoreEmptyRecords());
        self::assertSame([$recordTransformer], $result->getRecordTransformers());
        self::assertTrue($result->ignoreEmptyRecordsWithRequiredHeaders());
        self::assertTrue($result->ignoreHeadersCase());
    }

    public function testCreateSucceedsWithoutArguments(): void
    {
        $result = CsvParserConfig::create();

        self::assertNull($result->getRequiredHeaders());
        self::assertFalse($result->hasRequiredHeaders());
        self::assertNull($result->getGroupPrefixes());
        self::assertFalse($result->hasGroupPrefixes());
        self::assertFalse($result->ignoreEmptyRecords());
        self::assertSame([], $result->getRecordTransformers());
        self::assertFalse($result->ignoreEmptyRecordsWithRequiredHeaders());
        self::assertFalse($result->ignoreHeadersCase());
    }
}
