<?php
declare(strict_types=1);

namespace EonX\EasyBankFiles\Tests\Unit\Generation\Common\Exception;

use EonX\EasyBankFiles\Generation\Common\Enum\ValidationRule;
use EonX\EasyBankFiles\Generation\Common\Exception\ValidationFailedException;
use EonX\EasyBankFiles\Tests\Unit\AbstractUnitTestCase;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ValidationFailedException::class)]
final class ValidationFailedExceptionTest extends AbstractUnitTestCase
{
    public function testItKeepsErrorsCodeAndPreviousException(): void
    {
        $errors = [
            [
                'attribute' => 'some-attribute',
                'value' => 'some-value',
                'rule' => ValidationRule::Numeric,
            ],
        ];
        $previous = new Exception('some-previous-message');

        $exception = new ValidationFailedException($errors, 'Some message', 5, $previous);

        self::assertSame($errors, $exception->getErrors());
        self::assertSame(5, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }
}
