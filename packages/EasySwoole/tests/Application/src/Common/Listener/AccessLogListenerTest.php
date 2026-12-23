<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Listener;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccessLogListenerTest extends AbstractApplicationTestCase
{
    private const string SCRIPT = <<<'PHP'
        use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
        use Symfony\Component\HttpFoundation\Request;
        use Symfony\Component\HttpFoundation\Response;

        $kernel = new ApplicationKernel(getenv('KERNEL_ENVIRONMENT'), false);
        $kernel->boot();

        foreach (['/some-text?foo=bar&token=abc', '/buffered-output'] as $uri) {
            $request = Request::create($uri);
            $request->attributes->set('easy_swoole_enabled', true);
            $kernel->terminate($request, new Response());
        }
        PHP;

    /**
     * @see testItWritesAccessLog
     */
    public static function provideEnvironments(): iterable
    {
        yield 'configured access log' => [
            'environment' => 'access_log',
            'expectedLines' => [
                '+04:00] swoole.DEBUG: 127.0.0.1 - "GET /some-text?foo=bar&token=*REDACTED* HTTP/1.1" 200 '
                . '"Symfony" [] []',
            ],
        ];

        yield 'default access log' => [
            'environment' => 'test',
            'expectedLines' => [
                '+00:00] swoole.DEBUG: 127.0.0.1 - "GET /some-text HTTP/1.1" 200 "Symfony" [] []',
                '+00:00] swoole.DEBUG: 127.0.0.1 - "GET /buffered-output HTTP/1.1" 200 "Symfony" [] []',
            ],
        ];
    }

    /**
     * @param string[] $expectedLines
     */
    #[DataProvider('provideEnvironments')]
    public function testItWritesAccessLog(string $environment, array $expectedLines): void
    {
        $output = ScriptRunner::run(self::SCRIPT, ['KERNEL_ENVIRONMENT' => $environment]);

        $lines = \array_map(
            static fn(string $line): string => (string) \preg_replace('/^\[[^+]+/', '', $line),
            \explode(\PHP_EOL, \trim($output))
        );
        self::assertSame($expectedLines, $lines);
    }
}
