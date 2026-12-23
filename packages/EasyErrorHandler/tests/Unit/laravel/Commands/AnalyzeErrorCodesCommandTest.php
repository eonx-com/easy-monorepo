<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel\Commands;

use EonX\EasyErrorHandler\Tests\Stub\ErrorCode\ErrorCodeInterface;
use EonX\EasyErrorHandler\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Console\Application as ConsoleApplication;
use Symfony\Component\Filesystem\Filesystem;

final class AnalyzeErrorCodesCommandTest extends AbstractLaravelTestCase
{
    private const string FIXTURE_ENUM_DIR = __DIR__ . '/../../../Fixture/app/src/Enum';

    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = \sys_get_temp_dir() . '/' . \uniqid('easy-error-handler-', true);
        new Filesystem()
            ->mkdir($this->basePath . '/app');
    }

    protected function tearDown(): void
    {
        ConsoleApplication::forgetBootstrappers();
        new Filesystem()
            ->remove($this->basePath);

        parent::tearDown();
    }

    public function testHandleWithEnums(): void
    {
        new Filesystem()
            ->mirror(self::FIXTURE_ENUM_DIR, $this->basePath . '/app/Enum');

        $output = $this->executeCommand();

        self::assertSame(<<<'OUTPUT'
            +------------------+------------------------+
            | Error code group | Next error code to use |
            +------------------+------------------------+
            | PaymentCard*     | 206                    |
            | RefundAmountToo* | 103                    |
            | User*            | 302                    |
            +------------------+------------------------+

            The error code for the new group is 400.


            OUTPUT, $output);
    }

    public function testHandleWithInterface(): void
    {
        $output = $this->executeCommand([
            'easy-error-handler' => [
                'error_codes_category_size' => 10,
                'error_codes_interface' => ErrorCodeInterface::class,
            ],
        ]);

        self::assertSame(<<<'OUTPUT'
            +------------------+------------------------+
            | Error code group | Next error code to use |
            +------------------+------------------------+
            | ERROR_ORDER_*    | 24                     |
            | ERROR_PRODUCT_*  | 13                     |
            +------------------+------------------------+

            The error code for the new group is 30.


            OUTPUT, $output);
    }

    public function testHandleWithoutErrorCodes(): void
    {
        $output = $this->executeCommand();

        self::assertSame("No error code found.\n", $output);
    }

    private function executeCommand(?array $config = null): string
    {
        $app = $this->getApplication($config);
        $app->setBasePath($this->basePath);
        $consoleApplication = new ConsoleApplication($app, $app->make('events'), 'some-version');

        $consoleApplication->call('easy-error-handler:error-codes:analyze');

        return $consoleApplication->output();
    }
}
