<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\Builder;

use EonX\EasyApiPlatform\EasyErrorHandler\Builder\AbstractApiPlatformErrorResponseBuilder;
use Throwable;

final class NestedKeyErrorResponseBuilder extends AbstractApiPlatformErrorResponseBuilder
{
    public function buildData(Throwable $throwable, array $data): array
    {
        $data[$this->getKey('extended_exception_keys.class')] = $throwable::class;
        $data[$this->getKey('extended_exception_keys.some_unknown_key')] = 'some value';

        return parent::buildData($throwable, $data);
    }

    protected function buildViolations(Throwable $throwable): array
    {
        return [];
    }
}
