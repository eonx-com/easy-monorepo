<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Fixture\App\ActorResolver;

use BackedEnum;
use EonX\EasyActivity\Common\Entity\Actor;
use EonX\EasyActivity\Common\Entity\ActorInterface;
use EonX\EasyActivity\Common\Resolver\ActorResolverInterface;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Author;

final class CustomActorResolver implements ActorResolverInterface
{
    private string|BackedEnum|null $type = null;

    public function resolve(object $object): ActorInterface
    {
        $actorName = $object instanceof Author ? $object->getName() : 'actor-name';

        return new Actor($this->type ?? 'actor-type', 'actor-id', $actorName);
    }

    public function setActorType(string|BackedEnum $type): void
    {
        $this->type = $type;
    }
}
