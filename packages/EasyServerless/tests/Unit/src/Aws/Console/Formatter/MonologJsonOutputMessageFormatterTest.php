<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Aws\Console\Formatter;

use EonX\EasyServerless\Aws\Console\Formatter\MonologJsonOutputMessageFormatter;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class MonologJsonOutputMessageFormatterTest extends AbstractUnitTestCase
{
    public function testFormatKeepsMessageOutsideLambda(): void
    {
        $result = new MonologJsonOutputMessageFormatter()
            ->format(' Some message ');

        self::assertSame(' Some message ', $result);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testFormatKeepsMessageWithoutTextInLambda(): void
    {
        $result = new MonologJsonOutputMessageFormatter()
            ->format(" \n");

        self::assertSame(" \n", $result);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testFormatReturnsJsonInLambda(): void
    {
        $result = new MonologJsonOutputMessageFormatter()
            ->format(' Some message ');

        /** @var array{extra: array, level_name: string, message: string} $record */
        $record = \json_decode($result, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('Some message', $record['message']);
        self::assertSame('DEBUG', $record['level_name']);
        self::assertSame(['source' => 'php'], $record['extra']);
    }
}
