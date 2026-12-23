<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\ErrorCodes\Provider;

use EonX\EasyErrorHandler\ErrorCodes\Attribute\AsErrorCodes;
use EonX\EasyErrorHandler\ErrorCodes\Provider\ErrorCodesFromEnumProvider;
use EonX\EasyErrorHandler\ErrorCodes\ValueObject\ErrorCode;
use EonX\EasyErrorHandler\Tests\Fixture\App\Enum\PaymentErrorCode;
use EonX\EasyErrorHandler\Tests\Fixture\App\Enum\UserErrorCode;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class ErrorCodesFromEnumProviderTest extends TestCase
{
    private const string FIXTURE_SOURCE_DIR = __DIR__ . '/../../../../Fixture/app/src';

    private string $projectDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projectDir = \sys_get_temp_dir() . '/' . \uniqid('easy-error-handler-', true);
        new Filesystem()
            ->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        new Filesystem()
            ->remove($this->projectDir);

        parent::tearDown();
    }

    public function testLocateErrorCodesEnums(): void
    {
        $sut = new ErrorCodesFromEnumProvider(self::FIXTURE_SOURCE_DIR);

        $enums = $sut->locateErrorCodesEnums();

        self::assertEqualsCanonicalizing([PaymentErrorCode::class, UserErrorCode::class], $enums);
    }

    #[TestWith(['tests'])]
    #[TestWith(['var'])]
    #[TestWith(['vendor'])]
    public function testLocateErrorCodesEnumsSkipsExcludedDirectory(string $directory): void
    {
        new Filesystem()
            ->mirror(self::FIXTURE_SOURCE_DIR . '/Enum', $this->projectDir . '/' . $directory);
        $sut = new ErrorCodesFromEnumProvider($this->projectDir);

        $enums = $sut->locateErrorCodesEnums();

        self::assertSame([], $enums);
    }

    public function testProvide(): void
    {
        new Filesystem()
            ->copy(self::FIXTURE_SOURCE_DIR . '/Enum/UserErrorCode.php', $this->projectDir . '/UserErrorCode.php');
        $sut = new ErrorCodesFromEnumProvider($this->projectDir);

        $errorCodes = $sut->provide();

        self::assertSame(
            [
                ['UserLocked', 301, ['User', 'Locked'], ''],
                ['UserNotFound', 300, ['User', 'Not', 'Found'], ''],
            ],
            \array_map(static fn(ErrorCode $errorCode): array => [
                $errorCode->getOriginalName(),
                $errorCode->getErrorCode(),
                \array_values($errorCode->getSplitName()),
                $errorCode->getGroupSeparator(),
            ], $errorCodes)
        );
    }

    public function testProvideReturnsNothingForClassWithAttribute(): void
    {
        new Filesystem()
            ->copy(__DIR__ . '/../../../../Stub/ErrorCode/NotEnumErrorCode.php', $this->projectDir . '/SomeFile.php');
        $sut = new ErrorCodesFromEnumProvider($this->projectDir);

        $errorCodes = $sut->provide();

        self::assertSame([], $errorCodes);
    }

    public function testProvideSkipsFileWithSyntaxError(): void
    {
        new Filesystem()
            ->dumpFile(
                $this->projectDir . '/SomeFile.php',
                '<?php enum // ' . AsErrorCodes::class
            );
        $sut = new ErrorCodesFromEnumProvider($this->projectDir);

        $errorCodes = $sut->provide();

        self::assertSame([], $errorCodes);
    }
}
