<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Provider;

use EonX\EasyErrorHandler\Common\Provider\ErrorResponseBuilderProviderInterface;

final readonly class ErrorResponseBuilderProviderStub implements ErrorResponseBuilderProviderInterface
{
    public function __construct(
        private iterable $builders,
    ) {}

    public function getBuilders(): iterable
    {
        return $this->builders;
    }
}
