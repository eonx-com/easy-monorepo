<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Provider;

use EonX\EasyLogging\Provider\ProcessorConfigProviderInterface;

final readonly class ProcessorConfigProviderStub implements ProcessorConfigProviderInterface
{
    /**
     * @param \EonX\EasyLogging\Config\ProcessorConfigInterface[] $processorConfigs
     */
    public function __construct(
        private array $processorConfigs,
    ) {}

    /**
     * @return iterable<\EonX\EasyLogging\Config\ProcessorConfigInterface>
     */
    public function processors(): iterable
    {
        yield from $this->processorConfigs;
    }
}
