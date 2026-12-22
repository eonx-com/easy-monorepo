<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application;

use EonX\EasySecurity\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AbstractApplicationTestCase extends WebTestCase
{
    use ContainerServiceTrait;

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

    protected static function decodeResponse(Response $response): array
    {
        /** @var array $content */
        $content = \json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $content;
    }

    protected static function requestWithApiKey(KernelBrowser $client, string $uri, ?string $apiKey): Response
    {
        $client->request('GET', $uri, server: $apiKey === null ? [] : [
            'HTTP_AUTHORIZATION' => 'Basic ' . \base64_encode($apiKey),
        ]);

        return $client->getResponse();
    }
}
