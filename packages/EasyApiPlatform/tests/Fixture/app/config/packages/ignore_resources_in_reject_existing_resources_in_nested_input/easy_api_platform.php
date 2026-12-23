<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\OwnerCheckedResourceInterface;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Voucher;

return App::config([
    'easy_api_platform' => [
        'reject_existing_resources_in_nested_input' => [
            'ignored_resources' => [Voucher::class, OwnerCheckedResourceInterface::class],
        ],
    ],
]);
