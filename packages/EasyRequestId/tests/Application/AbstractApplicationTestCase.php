<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application;

use EonX\EasyRequestId\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyRequestId\Tests\Fixture\App\Listener\SentRequestListener;
use EonX\EasyTest\HttpClient\Trait\HttpClientApplicationTestTrait;
use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use EonX\EasyTest\Monolog\Trait\MonologTrait;
use Monolog\LogRecord;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use HttpClientApplicationTestTrait;
    use MonologTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $var = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new ApplicationKernel($options['environment'] ?? 'test', false);
    }

    protected static function getLogRecord(string $message): LogRecord
    {
        $record = \array_find(
            LogCollectorProcessor::getRecords(),
            static fn(LogRecord $record): bool => $record->message === $message
        );
        self::assertInstanceOf(LogRecord::class, $record);

        return $record;
    }

    protected static function handleRequest(string $uri, ?array $headers = null): Response
    {
        $request = Request::create($uri);
        $request->headers->add($headers ?? []);

        /** @var \Symfony\Component\HttpKernel\KernelInterface $kernel */
        $kernel = self::$kernel;

        return $kernel->handle($request);
    }

    protected static function sendHttpRequest(?array $headers = null): array
    {
        self::arrangeHttpResponse('https://example.com/');

        self::getContainer()->get(HttpClientInterface::class)
            ->request('GET', 'https://example.com/', [
                'headers' => $headers ?? [],
            ])
            ->getContent();

        return self::getContainer()->get(SentRequestListener::class)
            ->getHeaders();
    }
}
