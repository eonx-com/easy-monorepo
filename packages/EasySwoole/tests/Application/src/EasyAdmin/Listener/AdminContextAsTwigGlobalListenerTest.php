<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\EasyAdmin\Listener;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use stdClass;
use Twig\Environment;

final class AdminContextAsTwigGlobalListenerTest extends AbstractApplicationTestCase
{
    public function testItReplacesContextOnEachRequest(): void
    {
        $kernel = self::bootKernel();
        $contexts = [new stdClass(), new stdClass()];
        $results = [];

        foreach ($contexts as $context) {
            $request = self::createEasySwooleRequest('/some-text');
            $request->attributes->set(EA::CONTEXT_REQUEST_ATTRIBUTE, $context);
            $kernel->handle($request);
            $results[] = self::getService(Environment::class)->getGlobals()['ea'];
        }

        self::assertSame($contexts, $results);
    }
}
