<?php
declare(strict_types=1);

namespace EonX\EasyPipeline\Tests\Unit\Laravel;

use EonX\EasyPipeline\Exception\EmptyPipelinesListException;
use EonX\EasyPipeline\Factory\PipelineFactoryInterface;
use EonX\EasyPipeline\Laravel\EasyPipelineServiceProvider;
use EonX\EasyPipeline\Tests\Stub\Input\InputStub;
use EonX\EasyPipeline\Tests\Stub\Middleware\ChangeNameMiddlewareStub;
use EonX\EasyPipeline\Tests\Stub\Provider\MiddlewareProviderStub;
use EonX\EasyPipeline\Tests\Stub\Provider\PipelineNameAwareProviderMiddlewareProviderStub;
use EonX\EasyPipeline\Tests\Stub\Provider\ValidMiddlewareProviderStub;
use EonX\EasyPipeline\Tests\Unit\AbstractLaravelTestCase;
use Illuminate\Support\ServiceProvider;

final class EasyPipelineServiceProviderTest extends AbstractLaravelTestCase
{
    public function testConfiguredPipelineResolvesMiddlewareFromContainer(): void
    {
        $app = $this->getApplication();
        $app->make('config')
            ->set('easy-pipeline.pipelines', [
                'pipeline-1' => ValidMiddlewareProviderStub::class,
            ]);
        $app->instance('middleware1', new ChangeNameMiddlewareStub('bob'));
        $app->instance('middleware2', new ChangeNameMiddlewareStub('harry'));
        $app->register(EasyPipelineServiceProvider::class);
        $input = new InputStub('matt');

        $result = $app->make(PipelineFactoryInterface::class)
            ->create('pipeline-1')
            ->process($input);

        self::assertSame($input, $result);
        self::assertSame('harry', $input->getName());
    }

    public function testConfiguredPipelinesWithSameProviderUseTheirOwnNames(): void
    {
        $app = $this->getApplication();
        $app->make('config')
            ->set('easy-pipeline.pipelines', [
                'pipeline-1' => PipelineNameAwareProviderMiddlewareProviderStub::class,
                'pipeline-2' => PipelineNameAwareProviderMiddlewareProviderStub::class,
            ]);
        $app->register(EasyPipelineServiceProvider::class);
        $pipelineFactory = $app->make(PipelineFactoryInterface::class);
        $pipeline1 = $pipelineFactory->create('pipeline-1');
        $pipeline2 = $pipelineFactory->create('pipeline-2');

        $result1 = $pipeline1->process('test-');
        $result2 = $pipeline2->process('test-');

        self::assertSame('test-pipeline-1', $result1);
        self::assertSame('test-pipeline-2', $result2);
    }

    public function testEmptyProvidersListException(): void
    {
        $this->expectException(EmptyPipelinesListException::class);
        $this->expectExceptionMessage(
            'No pipelines to register. Please make sure your application has the expected configuration'
        );

        $app = $this->getApplication();

        $serviceProvider = new EasyPipelineServiceProvider($app);

        $serviceProvider->boot();
        $serviceProvider->register();
    }

    public function testItPublishesTheConfigFile(): void
    {
        ServiceProvider::$publishes = [];
        $app = $this->getApplication();
        $app->make('config')
            ->set('easy-pipeline.pipelines', [
                'pipeline-1' => ValidMiddlewareProviderStub::class,
            ]);
        $app->register(EasyPipelineServiceProvider::class);

        $app->boot();

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-pipeline.php' => $app->basePath(
                    'config/easy-pipeline.php'
                ),
            ],
            ServiceProvider::pathsToPublish(EasyPipelineServiceProvider::class)
        );
    }

    public function testPipelineFactoryIsShared(): void
    {
        $app = $this->getApplication();
        $app->make('config')
            ->set('easy-pipeline.pipelines', [
                'pipeline-1' => ValidMiddlewareProviderStub::class,
            ]);
        $app->register(EasyPipelineServiceProvider::class);

        $pipelineFactory = $app->make(PipelineFactoryInterface::class);

        self::assertSame($pipelineFactory, $app->make(PipelineFactoryInterface::class));
    }

    public function testRegisterPipelineFactorySuccess(): void
    {
        $app = $this->getApplication();
        /** @var \Illuminate\Config\Repository $config */
        $config = \config();
        $config->set('easy-pipeline.pipelines', [
            'pipeline-1' => 'provider-1',
        ]);

        new EasyPipelineServiceProvider($app)
            ->register();

        self::assertInstanceOf(PipelineFactoryInterface::class, $app->get(PipelineFactoryInterface::class));
    }

    public function testRegisterProviderSuccess(): void
    {
        $app = $this->getApplication();
        /** @var \Illuminate\Config\Repository $config */
        $config = \config();
        $config->set('easy-pipeline.pipelines', [
            'pipeline-1' => MiddlewareProviderStub::class,
        ]);

        new EasyPipelineServiceProvider($app)
            ->register();

        self::assertInstanceOf(
            MiddlewareProviderStub::class,
            $app->get(EasyPipelineServiceProvider::PIPELINES_PREFIX . 'pipeline-1')
        );
    }
}
