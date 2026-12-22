<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Stub\Serializer;

use EonX\EasyActivity\Common\Entity\ActivitySubjectInterface;
use EonX\EasyActivity\Common\Serializer\ActivitySubjectDataSerializerInterface;

final class ContextActivitySubjectDataSerializerStub implements ActivitySubjectDataSerializerInterface
{
    public function serialize(array $data, ActivitySubjectInterface $subject, ?array $context = null): string
    {
        return (string) \json_encode($context);
    }
}
