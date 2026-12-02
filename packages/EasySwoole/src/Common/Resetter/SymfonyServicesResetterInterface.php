<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Common\Resetter;

use Symfony\Component\DependencyInjection\ServicesResetterInterface;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetterInterface as HttpKernelServicesResetterInterface;

// Symfony 8.1 moved ServicesResetterInterface to the DependencyInjection component and deprecated the HttpKernel one.
// On 8.1+ the DependencyInjection interface also provides the HttpKernel name without loading the deprecated file
if (\interface_exists(ServicesResetterInterface::class)) {
    /**
     * @internal
     */
    interface SymfonyServicesResetterInterface extends ServicesResetterInterface {}
} else {
    /**
     * @internal
     */
    interface SymfonyServicesResetterInterface extends HttpKernelServicesResetterInterface {}
}
