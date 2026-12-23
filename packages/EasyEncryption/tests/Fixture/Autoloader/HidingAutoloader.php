<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\Autoloader;

use Composer\Autoload\ClassLoader;

final class HidingAutoloader
{
    public static function hide(string ...$classPrefixes): void
    {
        foreach (ClassLoader::getRegisteredLoaders() as $classLoader) {
            $classLoader->unregister();

            \spl_autoload_register(static function (string $class) use ($classLoader, $classPrefixes): void {
                foreach ($classPrefixes as $classPrefix) {
                    if (\str_starts_with($class, $classPrefix)) {
                        return;
                    }
                }

                $classLoader->loadClass($class);
            });
        }
    }
}
