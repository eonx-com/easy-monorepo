<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Provider;

use EonX\EasyApiToken\Tests\Stub\Provider\FirewallAwareDecoderProviderStub;
use EonX\EasyApiToken\Tests\Unit\AbstractSymfonyTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\FirewallMap as SecurityFirewallMap;

final class AbstractFirewallAwareDecoderProviderTest extends AbstractSymfonyTestCase
{
    /**
     * @see testDecoderProvider
     */
    public static function provideDecoderProviderData(): iterable
    {
        yield 'Null firewall' => [null];

        $request = new Request();
        $request->attributes->set('_firewall_context', 'firewall_context');

        yield 'Default firewall from container' => [
            'my-firewall',
            [
                __DIR__ . '/../../../../Fixture/config/default_firewall_context.php',
            ],
            [
                'firewall_context' => true,
            ],
            $request,
        ];
    }

    /**
     * @param string[]|null $configs
     * @param string[]|null $firewallMap
     */
    #[DataProvider('provideDecoderProviderData')]
    public function testDecoderProvider(
        ?string $expectedFirewall,
        ?array $configs = null,
        ?array $firewallMap = null,
        ?Request $request = null,
    ): void {
        $kernel = $this->getKernel($configs);
        $container = $kernel->getContainer();
        $requestStack = new RequestStack();
        if ($request !== null) {
            $requestStack->push($request);
        }
        $provider = new FirewallAwareDecoderProviderStub();

        $provider->setFirewallMap(new FirewallMap($container, $firewallMap ?? []));
        $provider->setRequestStack($requestStack);
        $provider->getDecoders();

        self::assertSame($expectedFirewall, $provider->getFirewall());
    }

    public function testGetDecodersKeepsFirewallUntilReset(): void
    {
        $request = new Request();
        $request->attributes->set('_firewall_context', 'firewall_context');
        $requestStack = new RequestStack();
        $requestStack->push($request);
        $provider = $this->createProviderWithFirewall($requestStack);
        $provider->getDecoders();
        $requestStack->pop();

        $provider->getDecoders();
        $firewallBeforeReset = $provider->getFirewall();
        $provider->reset();
        $provider->getDecoders();

        self::assertSame('my-firewall', $firewallBeforeReset);
        self::assertNull($provider->getFirewall());
    }

    public function testGetDecodersUsesFirewallOfMainRequestInSubRequest(): void
    {
        $request = new Request();
        $request->attributes->set('_firewall_context', 'firewall_context');
        $requestStack = new RequestStack();
        $requestStack->push($request);
        $requestStack->push(new Request());
        $provider = $this->createProviderWithFirewall($requestStack);

        $provider->getDecoders();

        self::assertSame('my-firewall', $provider->getFirewall());
    }

    public function testGetDecodersUsesNoFirewallWithUnsupportedFirewallMap(): void
    {
        $requestStack = new RequestStack();
        $requestStack->push(new Request());
        $provider = new FirewallAwareDecoderProviderStub();
        $provider->setFirewallMap(new SecurityFirewallMap());
        $provider->setRequestStack($requestStack);

        $provider->getDecoders();

        self::assertNull($provider->getFirewall());
    }

    private function createProviderWithFirewall(RequestStack $requestStack): FirewallAwareDecoderProviderStub
    {
        $container = $this->getKernel([__DIR__ . '/../../../../Fixture/config/default_firewall_context.php'])
            ->getContainer();
        $provider = new FirewallAwareDecoderProviderStub();
        $provider->setFirewallMap(new FirewallMap($container, ['firewall_context' => true]));
        $provider->setRequestStack($requestStack);

        return $provider;
    }
}
