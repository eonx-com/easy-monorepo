<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Bundle\EasyActivityBundleTest::testActivityLoggerStoresEntryWhenEasyDoctrineBundleIsNotEnabled
 * @see \EonX\EasyActivity\Tests\Unit\Bundle\EasyActivityBundleTest::testEasyDoctrineSubscriberIsNotRegisteredWhenEasyDoctrineBundleIsNotEnabled
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            Article::class => [],
        ],
    ],
]);
