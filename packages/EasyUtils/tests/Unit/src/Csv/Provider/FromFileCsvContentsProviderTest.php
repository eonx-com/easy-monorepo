<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Csv\Provider;

use EonX\EasyUtils\Csv\Exception\InvalidCsvFilenameException;
use EonX\EasyUtils\Csv\Provider\FromFileCsvContentsProvider;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class FromFileCsvContentsProviderTest extends AbstractUnitTestCase
{
    public function testGetContentsSucceeds(): void
    {
        $sut = new FromFileCsvContentsProvider(__DIR__ . '/../../../../Fixture/Csv/ignore_case.csv');

        $result = $sut->getContents();

        self::assertSame(
            [
                ['requiredheader', 'secondheader', 'third_header'],
                ['value1', 'value2', 'value3'],
            ],
            [...$result]
        );
    }

    public function testGetContentsThrowsExceptionWhenFileDoesNotExist(): void
    {
        $sut = new FromFileCsvContentsProvider('/some-directory/missing.csv');
        $this->expectException(InvalidCsvFilenameException::class);
        $this->expectExceptionMessage('File /some-directory/missing.csv does not exist or is not readable');

        [...$sut->getContents()];
    }
}
