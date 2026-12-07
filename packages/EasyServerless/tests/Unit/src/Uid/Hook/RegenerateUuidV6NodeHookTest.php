<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Uid\Hook;

use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyServerless\Uid\Hook\RegenerateUuidV6NodeHook;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionProperty;
use Symfony\Component\Uid\UuidV1;
use Symfony\Component\Uid\UuidV6;

final class RegenerateUuidV6NodeHookTest extends AbstractUnitTestCase
{
    #[RunInSeparateProcess]
    public function testAfterRestoreDoesNothingWhenNodeIsNotInitialized(): void
    {
        if (\property_exists(UuidV1::class, 'pid')) {
            self::markTestSkipped('Since symfony/uid 8.2, UuidV6 does not keep a node');
        }

        $node = new ReflectionProperty(UuidV6::class, 'node');
        $sut = new RegenerateUuidV6NodeHook();

        $sut->afterRestore();

        self::assertFalse($node->isInitialized());
    }

    #[RunInSeparateProcess]
    public function testAfterRestoreMakesUuidV6UseNewClockSequenceAndNode(): void
    {
        if (\property_exists(UuidV1::class, 'pid') === false) {
            self::markTestSkipped('Before symfony/uid 8.2, UuidV6 keeps its own node');
        }

        // The clock sequence and the node, e.g. 8a3f-1b2c3d4e5f60
        $previousClockSequenceAndNode = \substr(new UuidV6()->toRfc4122(), 19);
        // UuidV1 checks the process ID only when the clock moved more than 10 microseconds since the last generation,
        // which is always the case after a restore
        new ReflectionProperty(UuidV1::class, 'clock')
            ->setValue(null, 0);
        $sut = new RegenerateUuidV6NodeHook();

        $sut->afterRestore();

        self::assertNotSame($previousClockSequenceAndNode, \substr(new UuidV6()->toRfc4122(), 19));
    }

    #[RunInSeparateProcess]
    public function testAfterRestoreRegeneratesInitializedNode(): void
    {
        if (\property_exists(UuidV1::class, 'pid')) {
            self::markTestSkipped('Since symfony/uid 8.2, UuidV6 does not keep a node');
        }

        new UuidV6();
        $node = new ReflectionProperty(UuidV6::class, 'node');
        /** @var string $previousNode */
        $previousNode = $node->getValue();
        $sut = new RegenerateUuidV6NodeHook();

        $sut->afterRestore();

        /** @var string $newNode */
        $newNode = $node->getValue();
        self::assertNotSame($previousNode, $newNode);
        self::assertMatchesRegularExpression('/^[0-9a-f]{12}$/', $newNode);
        self::assertSame(1, (int) \hexdec(\substr($newNode, 0, 2)) & 0x01);
    }
}
