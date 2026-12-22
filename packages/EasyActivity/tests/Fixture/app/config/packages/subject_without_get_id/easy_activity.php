<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Tests\Fixture\App\Entity\Type;

/**
 * @see \EonX\EasyActivity\Tests\Unit\Doctrine\Resolver\DoctrineActivitySubjectResolverTest::testResolveThrowsExceptionWhenSubjectDoesNotHaveGetIdMethod
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            Type::class => [],
        ],
    ],
]);
