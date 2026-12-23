<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Unit\Bundle;

use EonX\EasyHttpClient\Bundle\CompilerPass\DecorateEasyWebhookClientCompilerPass;
use EonX\EasyHttpClient\Bundle\CompilerPass\DecorateMessengerSqsClientCompilerPass;
use EonX\EasyHttpClient\Bundle\EasyHttpClientBundle;
use EonX\EasyHttpClient\Bundle\Enum\ConfigParam;
use EonX\EasyHttpClient\PsrLogger\Listener\LogHttpRequestSentListener;
use EonX\EasyHttpClient\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsTransportFactory;

final class EasyHttpClientBundleTest extends AbstractUnitTestCase
{
    #[RunInSeparateProcess]
    public function testEasyWebhookClientIsNotDecoratedWhenEasyWebhookIsNotInstalled(): void
    {
        self::hideClass(EasyWebhookConfigServiceId::class);
        $container = new ContainerBuilder(new ParameterBag([
            ConfigParam::DecorateEasyWebhookClient->value => true,
        ]));

        new DecorateEasyWebhookClientCompilerPass()
            ->process($container);

        self::assertSame(['service_container'], $container->getServiceIds());
    }

    #[RunInSeparateProcess]
    public function testLoadExtensionThrowsExceptionWhenPsrLogIsNotInstalled(): void
    {
        self::hideClass(LoggerInterface::class);
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.environment' => 'test',
        ]));
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(LoggerInterface::class . ' is not available.');

        new EasyHttpClientBundle()
            ->getContainerExtension()?->load([
                [
                    'easy_bugsnag' => false,
                ],
            ], $container);
    }

    #[RunInSeparateProcess]
    public function testMessengerSqsClientIsNotDecoratedWhenAmazonSqsMessengerIsNotInstalled(): void
    {
        self::hideClass(AmazonSqsTransportFactory::class);
        $container = new ContainerBuilder(new ParameterBag([
            ConfigParam::DecorateMessengerSqsClient->value => true,
        ]));
        $container->register('http_client.transport');
        $container->register('messenger.transport.sqs.factory', AmazonSqsTransportFactory::class);

        new DecorateMessengerSqsClientCompilerPass()
            ->process($container);

        self::assertSame(
            AmazonSqsTransportFactory::class,
            $container->getDefinition('messenger.transport.sqs.factory')
                ->getClass()
        );
    }

    public function testMessengerSqsClientIsNotDecoratedWhenSqsTransportFactoryIsNotRegistered(): void
    {
        $container = new ContainerBuilder(new ParameterBag([
            ConfigParam::DecorateMessengerSqsClient->value => true,
        ]));
        $container->register('http_client.transport');

        new DecorateMessengerSqsClientCompilerPass()
            ->process($container);

        self::assertFalse($container->has('messenger.transport.sqs.factory'));
    }

    public function testPsrLoggerListenerLogsToPackageChannel(): void
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.environment' => 'test',
        ]));

        new EasyHttpClientBundle()
            ->getContainerExtension()?->load([
                [
                    'easy_bugsnag' => false,
                ],
            ], $container);

        self::assertSame(
            [
                [
                    'channel' => 'easy_http_client',
                ],
            ],
            $container->getDefinition(LogHttpRequestSentListener::class)
                ->getTag('monolog.logger')
        );
    }
}
