<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Common\Configurator;

use EonX\EasySecurity\Common\Context\SecurityContext;
use EonX\EasySecurity\Tests\Stub\Configurator\PermissionFromHeaderConfiguratorStub;
use EonX\EasySecurity\Tests\Stub\Configurator\UserFromHeaderConfiguratorStub;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class AbstractFromHeaderConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testValueOfFirstFilledHeaderIsUsed
     */
    public static function provideHeadersData(): iterable
    {
        yield 'Both headers are filled' => [
            'headers' => [
                'X-Another-Header' => 'another-value',
                'X-Some-Header' => 'some-value',
            ],
            'expectedValue' => 'some-value',
        ];

        yield 'First header is empty' => [
            'headers' => [
                'X-Another-Header' => 'another-value',
                'X-Some-Header' => '',
            ],
            'expectedValue' => 'another-value',
        ];
    }

    public function testPermissionNotSetWhenNotApiKeyToken(): void
    {
        $context = new SecurityContext();
        $configurator = new PermissionFromHeaderConfiguratorStub('my-permission', ['my-header']);
        $configurator->configure($context, new Request());

        self::assertFalse($context->hasPermission('my-permission'));
    }

    public function testPermissionSetWhenApiKeyToken(): void
    {
        $context = new SecurityContext();
        $request = new Request([], [], [], [], [], [
            'HTTP_my-header' => 'value',
        ]);

        $configurator = new PermissionFromHeaderConfiguratorStub('my-permission', ['my-header']);
        $configurator->configure($context, $request);

        self::assertTrue($context->hasPermission('my-permission'));
    }

    #[DataProvider('provideHeadersData')]
    public function testValueOfFirstFilledHeaderIsUsed(array $headers, string $expectedValue): void
    {
        $context = new SecurityContext();
        $request = new Request();
        $request->headers->add($headers);

        new UserFromHeaderConfiguratorStub(['X-Some-Header', 'X-Another-Header'])
            ->configure($context, $request);

        self::assertSame($expectedValue, $context->getUser()?->getUserIdentifier());
    }
}
