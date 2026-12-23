<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Resetter;

use ArrayObject;
use EonX\EasySwoole\Common\Resetter\AbstractAppStateResetter;

final class AppStateResetterStub extends AbstractAppStateResetter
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

    public function resetState(): void
    {
        $this->calls->append($this->name);
    }
}
