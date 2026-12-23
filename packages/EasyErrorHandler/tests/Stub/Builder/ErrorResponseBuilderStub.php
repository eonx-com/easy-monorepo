<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Builder;

use EonX\EasyErrorHandler\Common\Builder\AbstractErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerAwareInterface;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerAwareTrait;
use Throwable;

final class ErrorResponseBuilderStub extends AbstractErrorResponseBuilder implements ErrorHandlerAwareInterface
{
    use ErrorHandlerAwareTrait;

    public function __construct(
        private readonly string $name,
        ?int $priority = null,
    ) {
        parent::__construct($priority);
    }

    public function buildData(Throwable $throwable, array $data): array
    {
        $data['custom_message'] = $this->name;
        $data['custom_order'][] = $this->name;
        $data['custom_verbose'][$this->name] = $this->errorHandler->isVerbose();

        return parent::buildData($throwable, $data);
    }

    public function buildHeaders(Throwable $throwable, ?array $headers = null): ?array
    {
        $headers['X-Some-' . $this->name] = $this->name;

        return parent::buildHeaders($throwable, $headers);
    }
}
