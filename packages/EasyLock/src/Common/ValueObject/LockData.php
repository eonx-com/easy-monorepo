<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\ValueObject;

final class LockData
{
    public const float DEFAULT_TTL = 300.0;

    private bool $blocking = false;

    private bool $retry;

    public function __construct(
        private string $resource,
        private ?float $ttl = null,
        ?bool $retry = null,
        ?bool $blocking = null,
    ) {
        $this->retry = $retry ?? false;
        $this->blocking = $blocking ?? false;
    }

    public static function create(
        string $resource,
        ?float $ttl = null,
        ?bool $retry = null,
        ?bool $blocking = null,
    ): self {
        return new self($resource, $ttl, $retry, $blocking);
    }

    public function getResource(): string
    {
        return $this->resource;
    }

    public function getTtl(): ?float
    {
        return $this->ttl;
    }

    public function isBlocking(): bool
    {
        return $this->blocking;
    }

    public function shouldRetry(): bool
    {
        return $this->retry;
    }

    public function update(
        ?string $resource = null,
        ?float $ttl = null,
        ?bool $shouldRetry = null,
        ?bool $blocking = null,
    ): self {
        $this->resource = $resource ?? $this->resource;
        $this->ttl = $ttl ?? $this->ttl;
        $this->retry = $shouldRetry ?? $this->retry;
        $this->blocking = $blocking ?? $this->blocking;

        return $this;
    }
}
