<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\StreamWrapper;

use AllowDynamicProperties;
use Composer\Autoload\ClassLoader;
use RuntimeException;

#[AllowDynamicProperties]
final class PatchedSourceStreamWrapper
{
    use PatchedSourceStreamWrapperTrait {
        getStatistics as public stream_stat;
        isEndOfFile as public stream_eof;
        open as public stream_open;
        read as public stream_read;
        setOption as public stream_set_option;
    }

    /**
     * @param class-string $class
     * @param array<string, string> $replacements
     */
    public static function loadClass(string $class, array $replacements): void
    {
        if (\class_exists($class, false)) {
            throw new RuntimeException(\sprintf('The class "%s" is already loaded.', $class));
        }

        self::$replacements = $replacements;
        $path = self::findFile($class);

        \stream_wrapper_unregister('file');
        \stream_wrapper_register('file', self::class);

        require $path;
    }

    private static function findFile(string $class): string
    {
        foreach (ClassLoader::getRegisteredLoaders() as $classLoader) {
            $path = $classLoader->findFile($class);

            if (\is_string($path)) {
                return (string) \realpath($path);
            }
        }

        throw new RuntimeException(\sprintf('The class "%s" is not found.', $class));
    }
}
