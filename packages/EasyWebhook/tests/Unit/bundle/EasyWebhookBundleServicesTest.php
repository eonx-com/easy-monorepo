<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Bundle;

use EonX\EasyWebhook\Bundle\EasyWebhookBundle;
use EonX\EasyWebhook\Common\Middleware\SyncRetryMiddleware;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class EasyWebhookBundleServicesTest extends AbstractUnitTestCase
{
    public function testSyncRetryMiddlewareLogsToWebhookChannel(): void
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.environment' => 'test',
        ]));

        new EasyWebhookBundle()
            ->getContainerExtension()?->load([], $container);

        self::assertSame(
            [
                [
                    'channel' => 'webhook',
                ],
            ],
            $container->getDefinition(SyncRetryMiddleware::class)
                ->getTag('monolog.logger')
        );
    }
}
