<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasySecurity\SymfonySecurity\Authenticator\SecurityContextAuthenticator;
use Symfony\Component\Security\Core\User\InMemoryUser;

return App::config([
    'security' => [
        'access_control' => [
            [
                'path' => '^/(account|entry-point)/',
                'roles' => 'IS_AUTHENTICATED_FULLY',
            ],
        ],
        'firewalls' => [
            'api' => [
                'custom_authenticators' => [SecurityContextAuthenticator::class],
                'pattern' => '^/api/',
                'stateless' => true,
            ],
            'entry_point' => [
                'entry_point' => SecurityContextAuthenticator::class,
                'pattern' => '^/entry-point/',
                'stateless' => true,
            ],
            'login_form' => [
                'form_login' => [
                    'check_path' => 'easy_security.login',
                    'default_target_path' => 'account_user',
                    'enable_csrf' => true,
                    'login_path' => 'easy_security.login',
                ],
                'pattern' => '^/(account|easy-security)/',
                'provider' => 'in_memory',
            ],
        ],
        'password_hashers' => [
            InMemoryUser::class => 'plaintext',
        ],
        'providers' => [
            'in_memory' => [
                'memory' => [
                    'users' => [
                        [
                            'identifier' => 'some-username',
                            'password' => 'some-password',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
