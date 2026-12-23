<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit;

use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * This class has for objective to provide common features to all tests without having to update
 * the class they all extend.
 */
abstract class AbstractUnitTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $varDir = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($varDir)) {
            $filesystem->remove($varDir);
        }
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function getLocker(): LockerInterface
    {
        /** @var \EonX\EasyLock\Common\Locker\LockerInterface $locker */
        $locker = self::getService('test.locker');

        return $locker;
    }

    protected static function hideClass(string $hiddenClass): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader, $hiddenClass): void {
                if ($class !== $hiddenClass) {
                    $autoloader($class);
                }
            });
        }
    }
}
