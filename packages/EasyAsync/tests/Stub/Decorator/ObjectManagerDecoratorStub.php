<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Stub\Decorator;

use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectManagerDecorator;

/**
 * @extends \Doctrine\Persistence\ObjectManagerDecorator<\Doctrine\Persistence\ObjectManager>
 */
final class ObjectManagerDecoratorStub extends ObjectManagerDecorator
{
    public function __construct(ObjectManager $wrapped)
    {
        $this->wrapped = $wrapped;
    }
}
