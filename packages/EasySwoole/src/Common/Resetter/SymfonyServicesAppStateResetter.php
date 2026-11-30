<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Common\Resetter;

use EonX\EasyUtils\Common\Helper\HasPriorityTrait;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetterInterface;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Service\ShutdownInterface;

/**
 * Replaces the "services_resetter" service and delegates to the Symfony services resetter, so the services are reset
 * the Symfony way on every Symfony version. SymfonyServicesResetCompilerPass removes the cache pools from it.
 */
final class SymfonyServicesAppStateResetter implements AppStateResetterInterface, ServicesResetterInterface
{
    use HasPriorityTrait;

    public function __construct(
        private readonly ?ResetInterface $servicesResetter = null,
        ?int $priority = null,
    ) {
        $this->doSetPriority($priority);
    }

    public function reset(bool $shutdown = false): void
    {
        // Symfony < 8.2 resetters do not implement ShutdownInterface and do not accept the $shutdown argument
        if ($shutdown && $this->servicesResetter instanceof ShutdownInterface) {
            $this->servicesResetter->reset(true);

            return;
        }

        $this->servicesResetter?->reset();
    }

    public function resetState(): void
    {
        $this->reset();
    }
}
