<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\EasyAdmin\Subscriber;

use EasyCorp\Bundle\EasyAdminBundle\EventListener\AdminRouterSubscriber;
use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;

final class ResetEasyAdminStateSubscriberTest extends AbstractApplicationTestCase
{
    use PrivatePropertyAccessTrait;

    public function testStateOfAdminRouterIsResetOnTerminate(): void
    {
        self::bootKernel([
            'environment' => 'test_easy_admin',
        ]);
        self::handleHttpEvent('/cookies');
        $adminRouterSubscriber = self::getService(AdminRouterSubscriber::class);
        self::setPrivatePropertyValue($adminRouterSubscriber, 'requestAlreadyProcessedAsPrettyUrl', true);

        self::getService(SymfonyHttpHandler::class)->afterInvoke();

        self::assertFalse(
            self::getPrivatePropertyValue($adminRouterSubscriber, 'requestAlreadyProcessedAsPrettyUrl')
        );
    }
}
