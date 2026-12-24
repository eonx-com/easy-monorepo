<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\Transformer;

use EonX\EasyServerless\Aws\Transformer\HttpEventTransformerInterface;

final readonly class PathEventTransformer implements HttpEventTransformerInterface
{
    public function __construct(
        private string $path,
    ) {}

    public function transform(array $event): array
    {
        $event['path'] = $this->path;

        return $event;
    }
}
