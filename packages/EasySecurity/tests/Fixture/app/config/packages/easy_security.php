<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiToken\Common\Decoder\ApiKeyDecoder;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherPermission;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherRole;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomePermission;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomeRole;

return App::config([
    'easy_security' => [
        'login_form' => [
            'firewall_name' => 'login_form',
        ],
        'permissions_locations' => [
            AnotherPermission::class,
            SomePermission::class,
        ],
        'roles_locations' => [
            AnotherRole::class,
            SomeRole::class,
        ],
        'token_decoder' => ApiKeyDecoder::class,
        'voters' => [
            'permission_voter' => true,
            'provider_voter' => true,
            'role_voter' => true,
        ],
        'www_authenticate_header' => [
            'default_challenge' => 'Basic realm="some-realm"',
        ],
    ],
]);
