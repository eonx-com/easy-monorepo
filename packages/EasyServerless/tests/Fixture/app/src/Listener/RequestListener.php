<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use LogicException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener(priority: 40_000)]
final class RequestListener
{
    /**
     * @var string[]|null
     */
    private ?array $trustedProxies = null;

    public function __invoke(RequestEvent $event): void
    {
        $this->trustedProxies = Request::getTrustedProxies();
    }

    /**
     * @return string[]
     */
    public function getTrustedProxies(): array
    {
        return $this->trustedProxies ?? throw new LogicException('No request was received.');
    }
}
