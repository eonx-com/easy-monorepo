<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriber;
use EonX\EasyActivity\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriberInterface;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\Tests\Fixture\App\Logger\InMemoryActivityLogger;
use EonX\EasyTest\Tests\Fixture\App\Processor\SomeExtraProcessor;
use Faker\Factory;
use Faker\Generator;
use Symfony\Contracts\HttpClient\HttpClientInterface;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->alias(HttpClientInterface::class, 'http_client')
        ->public();

    $services->set(TestResponseFactory::class);

    $services->set('test.faker', Generator::class)
        ->factory([Factory::class, 'create'])
        ->public();

    $services->set(InMemoryActivityLogger::class);

    $services->set(SomeExtraProcessor::class);

    $services->set(EasyDoctrineEntityEventsSubscriberInterface::class, EasyDoctrineEntityEventsSubscriber::class)
        ->arg('$activityLogger', service(InMemoryActivityLogger::class))
        ->arg('$enabled', false);
};
