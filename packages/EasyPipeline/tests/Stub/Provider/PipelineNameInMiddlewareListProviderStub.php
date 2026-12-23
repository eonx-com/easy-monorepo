<?php
declare(strict_types=1);

namespace EonX\EasyPipeline\Tests\Stub\Provider;

use Closure;
use EonX\EasyPipeline\Provider\MiddlewareProviderInterface;
use EonX\EasyPipeline\Provider\PipelineNameAwareProviderInterface;
use EonX\EasyPipeline\Provider\PipelineNameAwareProviderTrait;

final class PipelineNameInMiddlewareListProviderStub implements
    MiddlewareProviderInterface,
    PipelineNameAwareProviderInterface
{
    use PipelineNameAwareProviderTrait;

    public function getMiddlewareList(): array
    {
        $pipelineName = $this->pipelineName;

        return [static fn(string $input, Closure $next): string => $next($input . $pipelineName)];
    }
}
