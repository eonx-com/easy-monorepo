<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Common\Factory\ActivityLogEntryFactoryTest::testCreateSucceedsWithFullySerializableProperties
 */
return App::config([
    'easy_activity' => [
        'fully_serializable_properties' => [
            'authorExtra',
        ],
        'subjects' => [
            Article::class => [
                'fully_serializable_properties' => [
                    'editorExtra',
                ],
            ],
        ],
    ],
]);
