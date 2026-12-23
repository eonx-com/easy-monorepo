<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Fixture\App\Transformer;

use EonX\EasyUtils\SensitiveData\Hydrator\ObjectHydratorInterface;
use EonX\EasyUtils\SensitiveData\Transformer\AbstractObjectTransformer;
use EonX\EasyUtils\Tests\Fixture\App\ValueObject\Customer;

final class CustomerObjectTransformer extends AbstractObjectTransformer implements ObjectHydratorInterface
{
    /**
     * @template T of object
     *
     * @param T $object
     *
     * @return T
     */
    public function hydrate(object $object, array $sanitizedData): object
    {
        if ($object instanceof Customer) {
            $object = clone $object;
            $object->name = $sanitizedData['name'];
            $object->password = $sanitizedData['password'];
        }

        return $object;
    }

    public function supports(object $object): bool
    {
        return $object instanceof Customer;
    }

    public function transform(object $object): array
    {
        return \get_object_vars($object);
    }
}
