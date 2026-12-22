<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasySecurity\Tests\Application\Bundle\EasySecurityBundleTest::testDefaultConfiguratorsAreNotRegisteredWhenDisabled
 */
return App::config([
    'easy_security' => [
        'default_configurators' => false,
    ],
]);
