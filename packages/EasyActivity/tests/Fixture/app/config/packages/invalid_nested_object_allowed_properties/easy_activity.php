<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Author;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Bundle\EasyActivityBundleTest::provideInvalidConfigs
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            Article::class => [
                'nested_object_allowed_properties' => [
                    Author::class => 'name',
                ],
            ],
        ],
    ],
]);
