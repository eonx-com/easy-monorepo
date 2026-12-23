<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit;

use EonX\EasyRepository\Tests\Stub\Kernel\ApplicationKernelStub;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use ReflectionClass;
use ReflectionMethod;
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
        return ApplicationKernelStub::class;
    }

    protected function getMethodAsPublic(string $className, string $methodName): ReflectionMethod
    {
        return new ReflectionClass($className)
            ->getMethod($methodName);
    }
}
