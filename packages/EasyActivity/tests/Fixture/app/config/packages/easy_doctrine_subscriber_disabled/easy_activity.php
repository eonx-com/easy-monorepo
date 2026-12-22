<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;

/**
 * @see \EonX\EasyActivity\Tests\Unit\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriberTest::testLoggerDoesNothingWhenSubscriberIsDisabledInConfig
 * @see \EonX\EasyActivity\Tests\Unit\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriberTest::testLoggerSucceedsWhenSubscriberIsEnabledAtRuntime
 */
return App::config([
    'easy_activity' => [
        'easy_doctrine' => [
            'subscriber' => [
                'enabled' => false,
            ],
        ],
        'subjects' => [
            Article::class => [],
        ],
    ],
]);
