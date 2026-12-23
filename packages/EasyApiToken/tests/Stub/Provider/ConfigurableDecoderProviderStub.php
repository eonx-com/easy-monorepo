<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Stub\Provider;

use EonX\EasyApiToken\Common\Provider\DecoderProviderInterface;

final readonly class ConfigurableDecoderProviderStub implements DecoderProviderInterface
{
    /**
     * @param \EonX\EasyApiToken\Common\Decoder\DecoderInterface[] $decoders
     */
    public function __construct(
        private array $decoders,
        private ?string $defaultDecoder = null,
        private int $priority = 0,
    ) {}

    public function getDecoders(): iterable
    {
        return $this->decoders;
    }

    public function getDefaultDecoder(): ?string
    {
        return $this->defaultDecoder;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }
}
