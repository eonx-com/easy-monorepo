<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use stdClass;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Bundle\EasyActivityBundleTest::testItSucceedsPrependConfig
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            Article::class => [],
            stdClass::class => [],
        ],
    ],
]);
