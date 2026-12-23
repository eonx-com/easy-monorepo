<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\EasyBatch\Resetter;

use EonX\EasyBatch\Common\Processor\BatchProcessor;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Symfony\Component\HttpFoundation\Response;

final class BatchProcessorResetterTest extends AbstractApplicationTestCase
{
    use PrivatePropertyAccessTrait;

    public function testItResetsBatchProcessorAfterRequest(): void
    {
        /** @var \EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel(['environment' => 'easy_packages']);
        $batchProcessor = self::getService(BatchProcessor::class);
        self::setPrivatePropertyValue($batchProcessor, 'cache', ['some-batch-item-id' => true]);

        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());

        self::assertSame([], self::getPrivatePropertyValue($batchProcessor, 'cache'));
    }
}
