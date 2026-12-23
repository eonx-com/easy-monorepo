<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\DataCollector;

use EonX\EasyUtils\Tests\Fixture\App\DataCollector\QueueStatusDataCollector;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class AbstractDataCollectorTest extends AbstractUnitTestCase
{
    public function testGetNameReturnsClassName(): void
    {
        $sut = new QueueStatusDataCollector();

        $result = $sut->getName();

        self::assertSame(QueueStatusDataCollector::class, $result);
    }

    public function testGetTemplateReturnsTemplateInPackageNamespace(): void
    {
        $result = QueueStatusDataCollector::getTemplate();

        self::assertSame('@EasyUtils/collector/queue_status_collector.html.twig', $result);
    }
}
