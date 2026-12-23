<?php
declare(strict_types=1);

namespace EonX\EasyPipeline\Tests\Unit\Factory;

use EonX\EasyPipeline\Exception\InvalidMiddlewareProviderException;
use EonX\EasyPipeline\Exception\PipelineNotFoundException;
use EonX\EasyPipeline\Factory\IlluminatePipelineFactory;
use EonX\EasyPipeline\Laravel\EasyPipelineServiceProvider;
use EonX\EasyPipeline\Pipeline\PipelineInterface;
use EonX\EasyPipeline\Provider\MiddlewareProviderInterface;
use EonX\EasyPipeline\Tests\Stub\Provider\PipelineNameAwareProviderMiddlewareProviderStub;
use EonX\EasyPipeline\Tests\Stub\Provider\PipelineNameInMiddlewareListProviderStub;
use EonX\EasyPipeline\Tests\Stub\Provider\ValidMiddlewareProviderStub;
use EonX\EasyPipeline\Tests\Unit\AbstractLaravelTestCase;
use stdClass;

final class IlluminatePipelineFactoryTest extends AbstractLaravelTestCase
{
    public function testCreateCachesPipelineByName(): void
    {
        $app = $this->getApplication();
        $app->instance('pipeline-1', new ValidMiddlewareProviderStub());
        $app->instance('pipeline-2', new ValidMiddlewareProviderStub());
        $factory = new IlluminatePipelineFactory($app, ['pipeline-1', 'pipeline-2']);

        $pipeline1 = $factory->create('pipeline-1');
        $pipeline2 = $factory->create('pipeline-2');

        self::assertNotSame($pipeline1, $pipeline2);
        self::assertSame($pipeline1, $factory->create('pipeline-1'));
        self::assertSame($pipeline2, $factory->create('pipeline-2'));
    }

    public function testCreatePipelineSuccessfullyWithPrefixAndCacheResolved(): void
    {
        $prefix = EasyPipelineServiceProvider::PIPELINES_PREFIX;

        $app = $this->getApplication();
        $app->instance($prefix . 'pipeline', new ValidMiddlewareProviderStub());

        $factory = new IlluminatePipelineFactory($app, ['pipeline'], $prefix);
        $pipeline = $factory->create('pipeline');

        self::assertInstanceOf(PipelineInterface::class, $pipeline);
        self::assertEquals(\spl_object_hash($pipeline), \spl_object_hash($factory->create('pipeline')));
    }

    public function testCreateSetsNameOfEachPipelineOnSharedProvider(): void
    {
        $app = $this->getApplication();
        $provider = new PipelineNameInMiddlewareListProviderStub();
        $app->instance('pipeline-1', $provider);
        $app->instance('pipeline-2', $provider);
        $factory = new IlluminatePipelineFactory($app, ['pipeline-1', 'pipeline-2']);

        $pipeline1 = $factory->create('pipeline-1');
        $pipeline2 = $factory->create('pipeline-2');

        $output1 = $pipeline1->process('test-');
        $output2 = $pipeline2->process('test-');

        self::assertSame('test-pipeline-1', $output1);
        self::assertSame('test-pipeline-2', $output2);
    }

    public function testInvalidMiddlewareProviderForInvalidInterface(): void
    {
        $this->expectException(InvalidMiddlewareProviderException::class);
        $this->expectExceptionMessage(
            'middleware provider "stdClass" does not implement ' . MiddlewareProviderInterface::class
        );

        $app = $this->getApplication();
        $app->instance('pipeline', new stdClass());

        new IlluminatePipelineFactory($app, ['pipeline'])->create('pipeline');
    }

    public function testPipelineNameAwareMiddlewareSetsName(): void
    {
        $app = $this->getApplication();
        $app->instance('pipeline', new PipelineNameAwareProviderMiddlewareProviderStub());

        $pipeline = new IlluminatePipelineFactory($app, ['pipeline'])->create('pipeline');

        self::assertEquals('test-pipeline', $pipeline->process('test-'));
    }

    public function testPipelineNotFoundException(): void
    {
        $this->expectException(PipelineNotFoundException::class);
        $this->expectExceptionMessage('no middleware provider configured for pipeline "invalid"');

        $app = $this->getApplication();
        $app->instance('invalid', new ValidMiddlewareProviderStub());

        new IlluminatePipelineFactory($app, [])->create('invalid');
    }
}
