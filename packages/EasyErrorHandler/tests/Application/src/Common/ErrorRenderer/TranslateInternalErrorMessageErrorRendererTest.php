<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\ErrorRenderer;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

#[WithEnvironmentVariable('APP_RUNTIME_MODE', 'web=1')]
final class TranslateInternalErrorMessageErrorRendererTest extends AbstractApplicationTestCase
{
    #[TestWith(['test', 'some.exception_message'])]
    #[TestWith(['translate_internal_messages', 'Un message interne avec some-param'])]
    public function testRender(string $environment, string $expectedMessage): void
    {
        self::bootKernel(['environment' => $environment, 'debug' => true]);

        $response = self::request('/failures/translatable', 'text/html');

        self::assertStringContainsString('<title>' . $expectedMessage, (string) $response->getContent());
    }
}
