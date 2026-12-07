<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Uid\Hook;

use EonX\EasyServerless\SnapStart\Hook\AfterRestoreHookInterface;
use ReflectionProperty;
use Symfony\Component\Uid\UuidV1;
use Symfony\Component\Uid\UuidV6;

/**
 * UuidV6 picks a random node once per process and keeps it in a static property, so a node picked before the snapshot
 * would be shared by every restored execution environment, leaving only the timestamp and the 14-bit clock sequence to
 * keep their UUIDs apart.
 */
final readonly class RegenerateUuidV6NodeHook implements AfterRestoreHookInterface
{
    public function afterRestore(): void
    {
        // Since symfony/uid 8.2, UuidV1 generates the UuidV6 too, and picks a new clock sequence and node when the
        // process ID changes. A restored execution environment keeps the process ID of the snapshot, so the process ID
        // that UuidV1 keeps is reset: its next generation picks a new clock sequence and node, for UuidV1 too. UuidV1
        // compares the process ID only when its clock moved more than 10 microseconds, so its last clock reading is
        // reset too
        if (\property_exists(UuidV1::class, 'pid')) {
            new ReflectionProperty(UuidV1::class, 'pid')
                ->setValue(null, 0);
            new ReflectionProperty(UuidV1::class, 'clock')
                ->setValue(null, 0);

            return;
        }

        $node = new ReflectionProperty(UuidV6::class, 'node');

        // UuidV6 picks the node on its first generation
        if ($node->isInitialized() === false) {
            return;
        }

        // Same format as the node picked by UuidV6::generate(), the multicast bit marks a random node
        $node->setValue(null, \sprintf('%06x%06x', \random_int(0, 0xFFFFFF) | 0x010000, \random_int(0, 0xFFFFFF)));
    }
}
