<?php
declare(strict_types=1);

namespace EonX\EasyPipeline\Tests\Unit\Pipeline;

use Closure;
use EonX\EasyPipeline\Exception\EmptyMiddlewareListException;
use EonX\EasyPipeline\Pipeline\IlluminatePipeline;
use EonX\EasyPipeline\Tests\Stub\Input\InputStub;
use EonX\EasyPipeline\Tests\Stub\Middleware\ChangeNameMiddlewareStub;
use EonX\EasyPipeline\Tests\Stub\Middleware\LoggerAwareChangeNameMiddlewareStub;
use EonX\EasyPipeline\Tests\Stub\Middleware\LogInputMiddlewareStub;
use EonX\EasyPipeline\Tests\Unit\AbstractLaravelTestCase;
use Illuminate\Pipeline\Pipeline;

final class IlluminatePipelineTest extends AbstractLaravelTestCase
{
    public function actAsMiddleware(mixed $input, Closure $next): mixed
    {
        // Just pass input to next
        return $next($input);
    }

    public function testEmptyMiddlewareListException(): void
    {
        $this->expectException(EmptyMiddlewareListException::class);
        $this->expectExceptionMessage('given middleware list is empty');

        new IlluminatePipeline(new Pipeline(), []);
    }

    public function testProcessGroupsLogsByCustomMiddlewareName(): void
    {
        $pipeline = new IlluminatePipeline(new Pipeline(), [
            new LoggerAwareChangeNameMiddlewareStub(new ChangeNameMiddlewareStub('bob'), 'custom-name'),
            new LoggerAwareChangeNameMiddlewareStub(new ChangeNameMiddlewareStub('harry')),
            new LoggerAwareChangeNameMiddlewareStub(new ChangeNameMiddlewareStub('brandon'), 'custom-name'),
        ]);

        $pipeline->process(new InputStub('matt'));

        self::assertSame([
            'custom-name' => [
                'Changed name "matt" to "bob"',
                'Changed name "harry" to "brandon"',
            ],
            LoggerAwareChangeNameMiddlewareStub::class => ['Changed name "bob" to "harry"'],
        ], $pipeline->getLogs());
    }

    public function testProcessInputThroughMiddlewareListSuccessfullyWithLogs(): void
    {
        $middlewareList = [
            new ChangeNameMiddlewareStub('bob'),
            new LoggerAwareChangeNameMiddlewareStub(new ChangeNameMiddlewareStub('harry')),
            new LoggerAwareChangeNameMiddlewareStub(new ChangeNameMiddlewareStub('brandon')),
            function ($input, $next) {
                if ($input instanceof InputStub) {
                    $input->setName('nathan');
                }

                return $next($input);
            },
            $this->actAsMiddleware(...),
        ];

        $pipeline = new IlluminatePipeline(new Pipeline(), $middlewareList);
        $input = new InputStub('matt');

        $pipeline->process($input);

        $this->assertNameAndLogs($input->getName(), $pipeline->getLogs());

        $pipeline->process($input);

        $this->assertNameAndLogs($input->getName(), $pipeline->getLogs());
    }

    public function testProcessLogsToOwnPipelineWithSharedMiddleware(): void
    {
        $middleware = new LogInputMiddlewareStub();
        $pipeline1 = new IlluminatePipeline(new Pipeline(), [$middleware]);
        $pipeline2 = new IlluminatePipeline(new Pipeline(), [$middleware]);

        $pipeline1->process('some-input-1');
        $pipeline2->process('some-input-2');

        self::assertSame([LogInputMiddlewareStub::class => ['some-input-1']], $pipeline1->getLogs());
        self::assertSame([LogInputMiddlewareStub::class => ['some-input-2']], $pipeline2->getLogs());
    }

    public function testProcessLogsUnderConcreteClassOfInheritedMiddleware(): void
    {
        $pipeline = new IlluminatePipeline(new Pipeline(), [new LogInputMiddlewareStub()]);

        $pipeline->process('some-input');

        self::assertSame([LogInputMiddlewareStub::class], \array_keys($pipeline->getLogs()));
    }

    public function testProcessReturnsOutputAndLogsOfEachInput(): void
    {
        $pipeline = new IlluminatePipeline(new Pipeline(), [new LogInputMiddlewareStub()]);

        $output1 = $pipeline->process(['some-key-1' => 'some-value-1']);
        $logs1 = $pipeline->getLogs();
        $output2 = $pipeline->process(['some-key-2' => 'some-value-2']);
        $logs2 = $pipeline->getLogs();

        self::assertSame(['some-key-1' => 'some-value-1'], $output1);
        self::assertSame([LogInputMiddlewareStub::class => [['some-key-1' => 'some-value-1']]], $logs1);
        self::assertSame(['some-key-2' => 'some-value-2'], $output2);
        self::assertSame([LogInputMiddlewareStub::class => [['some-key-2' => 'some-value-2']]], $logs2);
    }

    /**
     * @param string[] $logs
     */
    private function assertNameAndLogs(string $name, array $logs): void
    {
        self::assertEquals('nathan', $name);
        self::assertEquals([
            LoggerAwareChangeNameMiddlewareStub::class => [
                'Changed name "bob" to "harry"',
                'Changed name "harry" to "brandon"',
            ],
        ], $logs);
    }
}
