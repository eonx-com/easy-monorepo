<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Bundle\CompilerPass;

use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class SymfonyServicesResetCompilerPass implements CompilerPassInterface
{
    private const string SERVICES_RESETTER = 'services_resetter';

    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(SymfonyServicesAppStateResetter::class) === false) {
            return;
        }

        $symfonyServicesAppStateResetter = $container->getDefinition(SymfonyServicesAppStateResetter::class);

        if ($container->hasDefinition(self::SERVICES_RESETTER) === false) {
            $symfonyServicesAppStateResetter->setArgument('$servicesResetter', null);

            return;
        }

        // It is important to call `setArguments` instead of `setArgument` here
        $symfonyServicesAppStateResetter->setArguments([
            '$servicesResetter' => $container->getDefinition(self::SERVICES_RESETTER),
        ]);
        $symfonyServicesAppStateResetter->setPublic(true);

        $container->setDefinition(self::SERVICES_RESETTER, $symfonyServicesAppStateResetter);
        $container->removeDefinition(SymfonyServicesAppStateResetter::class);
    }
}
