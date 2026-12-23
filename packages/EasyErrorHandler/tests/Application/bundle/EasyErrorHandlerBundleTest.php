<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bundle;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\Autoloader\NamespaceHidingAutoloader;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\DependencyInjection\Exception\LogicException;

final class EasyErrorHandlerBundleTest extends AbstractApplicationTestCase
{
    public function testBootThrowsExceptionWithoutEasyBugsnagBundle(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Install EasyBugsnagBundle to use Bugsnag integration.');

        self::bootKernel(['environment' => 'without_easy_bugsnag']);
    }

    #[RunInSeparateProcess]
    public function testBootWithoutMessengerInstalled(): void
    {
        NamespaceHidingAutoloader::hide('Symfony\\Component\\Messenger\\');

        self::bootKernel(['environment' => 'without_messenger']);
        $response = self::request('/failures/not-found');

        self::assertSame(404, $response->getStatusCode());
    }
}
