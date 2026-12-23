<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel\HttpHandlers;

use Bref\Context\Context;
use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use EonX\EasyServerless\Laravel\HttpHandlers\OctaneHttpHandler;
use EonX\EasyServerless\Tests\Fixture\Factory\OctaneApplicationFactory;
use EonX\EasyServerless\Tests\Fixture\Transformer\PathEventTransformer;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Filesystem\Filesystem;

final class OctaneHttpHandlerTest extends AbstractUnitTestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = \sys_get_temp_dir() . '/' . \uniqid('easy-serverless-octane-', true);
        $filesystem = new Filesystem();
        $filesystem->dumpFile(
            $this->basePath . '/bootstrap/app.php',
            \sprintf('<?php return \\%s::create(dirname(__DIR__));', OctaneApplicationFactory::class)
        );
        $filesystem->dumpFile($this->basePath . '/composer.json', '{"autoload":{"psr-4":{"App\\\\":"app/"}}}');
        $filesystem->mkdir([$this->basePath . '/bootstrap/cache', $this->basePath . '/storage/framework/views']);
    }

    protected function tearDown(): void
    {
        new Filesystem()
            ->remove($this->basePath);

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function testHandleMergesCookiesSentInSeveralHeaders(): void
    {
        $response = new OctaneHttpHandler($this->basePath)
            ->handle(self::createEvent(), Context::fake());

        self::assertSame(200, $response['statusCode']);
        self::assertJsonStringEqualsJsonString('{"first":"1","second":"2"}', $response['body']);
    }

    #[RunInSeparateProcess]
    public function testHandleSetsRequestContext(): void
    {
        new OctaneHttpHandler($this->basePath)
            ->handle(self::createEvent(), Context::fake());

        self::assertSame(['stage' => 'some-stage'], LambdaContextHelper::getRequestContext());
        self::assertSame('{"stage":"some-stage"}', $_ENV['LAMBDA_REQUEST_CONTEXT']);
        self::assertSame('{"stage":"some-stage"}', \getenv('LAMBDA_REQUEST_CONTEXT'));
    }

    #[RunInSeparateProcess]
    public function testHandleUsesCustomEventTransformer(): void
    {
        $sut = new OctaneHttpHandler($this->basePath, new PathEventTransformer('/cookies'));

        $response = $sut->handle([
            'httpMethod' => 'GET',
            'path' => '/not-found',
            'requestContext' => [],
        ], Context::fake());

        self::assertSame(200, $response['statusCode']);
    }

    private static function createEvent(): array
    {
        return [
            'httpMethod' => 'GET',
            'multiValueHeaders' => [
                'cookie' => ['first=1', 'second=2'],
            ],
            'path' => '/cookies',
            'requestContext' => [
                'stage' => 'some-stage',
            ],
        ];
    }
}
