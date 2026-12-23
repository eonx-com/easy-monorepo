<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Common\Factory\ActivityLogEntryFactoryTest::testCreateSucceedsWithAllowedPropertiesOfRelatedObject
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            Article::class => [
                'allowed_properties' => [
                    'title',
                    [
                        'author' => [
                            'id',
                            'name',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
