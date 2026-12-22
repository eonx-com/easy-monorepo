<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Application;

use EonX\EasyPagination\Tests\Fixture\App\Kernel\ApplicationKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $var = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new ApplicationKernel($options['environment'] ?? 'test', false);
    }

    protected static function requestPagination(string $uri): array
    {
        /** @var \Symfony\Component\HttpKernel\KernelInterface $kernel */
        $kernel = self::$kernel;
        $response = $kernel->handle(Request::create($uri));

        return (array) \json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }
}
