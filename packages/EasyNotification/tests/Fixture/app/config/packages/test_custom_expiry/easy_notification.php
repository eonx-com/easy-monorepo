<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyNotification\Tests\Application\Bundle\EasyNotificationBundleTest::testConfigIsRequestedAgainAfterExpiry
 */
return App::config([
    'easy_notification' => [
        'config_expires_after' => 60,
    ],
]);
