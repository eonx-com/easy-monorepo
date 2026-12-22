<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasySecurity\Tests\Application\SymfonySecurity\Controller\EasySecurityLoginControllerTest::testLoginFormThrowsExceptionForLoggedInUserWithoutDefaultTargetPath
 */
return App::config([
    'security' => [
        'firewalls' => [
            'login_form' => [
                'form_login' => [
                    'default_target_path' => null,
                ],
            ],
        ],
    ],
]);
