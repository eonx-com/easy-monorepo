<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\ValueObject;

final class LockData
{
    public const float DEFAULT_TTL = 300.0;

    private bool $blocking = false;

    private ?float $deadline = null;

    private bool $retry;

    public function __construct(
        private string $resource,
        private ?float $ttl = null,
        ?bool $retry = null,
        ?bool $blocking = null,
        ?float $deadline = null,
    ) {
        $this->retry = $retry ?? false;
        $this->blocking = $blocking ?? false;
        $this->deadline = $deadline;
    }

    public static function create(
        string $resource,
        ?float $ttl = null,
        ?bool $retry = null,
        ?bool $blocking = null,
        ?float $deadline = null,
    ): self {
        return new self($resource, $ttl, $retry, $blocking, $deadline);
    }

    public function getDeadline(): ?float
    {
        return $this->deadline;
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
        ?float $deadline = null,
    ): self {
        $this->resource = $resource ?? $this->resource;
        $this->ttl = $ttl ?? $this->ttl;
        $this->retry = $shouldRetry ?? $this->retry;
        $this->blocking = $blocking ?? $this->blocking;
        $this->deadline = $deadline ?? $this->deadline;

        return $this;
    }
}
