<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Initializer;

use ArrayObject;
use EonX\EasySwoole\Common\Initializer\AbstractAppStateInitializer;

final class AppStateInitializerStub extends AbstractAppStateInitializer
{
    /**
     * @param \ArrayObject<int, string> $calls
     */
    public function __construct(
        private readonly ArrayObject $calls,
        private readonly string $name,
        ?int $priority = null,
    ) {
        parent::__construct($priority);
    }

    public function initState(): void
    {
        $this->calls->append($this->name);
    }
}
