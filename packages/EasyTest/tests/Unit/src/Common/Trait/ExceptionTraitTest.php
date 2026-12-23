<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\Common\Trait\ExceptionTrait;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExceptionTraitTest extends TestCase
{
    use ExceptionTrait;

    /**
     * @see testAssertThrownExceptionFails
     */
    public static function provideNotMatchingExpectations(): iterable
    {
        yield 'another code' => [
            'expectations' => [
                'code' => 2,
                'previousException' => InvalidArgumentException::class,
            ],
            'expectedMessage' => 'Failed asserting that 1 is identical to 2.',
        ];

        yield 'previous exception is not mentioned' => [
            'expectations' => [
                'code' => 1,
            ],
            'expectedMessage' => 'is null.',
        ];

        yield 'previous exception of another class' => [
            'expectations' => [
                'code' => 1,
                'previousException' => RuntimeException::class,
            ],
            'expectedMessage' => \sprintf('is an instance of class %s.', RuntimeException::class),
        ];

        yield 'another message' => [
            'expectations' => [
                'code' => 1,
                'expectedMessage' => 'another-message',
                'previousException' => InvalidArgumentException::class,
            ],
            'expectedMessage' => 'Failed asserting that two strings are identical.',
        ];
    }

    #[DataProvider('provideNotMatchingExpectations')]
    public function testAssertThrownExceptionFails(array $expectations, string $expectedMessage): void
    {
        $this->safeCall(static function (): never {
            throw new RuntimeException('some-message', 1, new InvalidArgumentException());
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->assertThrownException(RuntimeException::class, ...$expectations);
    }

    public function testAssertThrownExceptionFailsWhenNothingWasThrown(): void
    {
        $this->safeCall(static function (): void {});

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Failed asserting that null is not null.');

        $this->assertThrownException(RuntimeException::class);
    }

    /**
     * @param class-string<\Throwable> $appExceptionClass
     */
    #[TestWith(['App\Exception\SomeException'])]
    public function testAssertThrownExceptionFailsWhenTheCodeOfAnAppExceptionIsNotMentioned(
        string $appExceptionClass,
    ): void {
        \class_alias(RuntimeException::class, $appExceptionClass);
        $this->safeCall(static function (): never {
            throw new RuntimeException('some-message', 1);
        });

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage("Didn't you forget to define the error code?");

        $this->assertThrownException($appExceptionClass);
    }

    public function testAssertThrownExceptionRethrowsAnExceptionOfAnotherClass(): void
    {
        $exception = new RuntimeException('some-message');
        $this->safeCall(static fn(): never => throw $exception);
        $this->expectOutputRegex(\sprintf(
            '/Expected %s but got %s/',
            LogicException::class,
            RuntimeException::class
        ));

        try {
            $this->assertThrownException(LogicException::class);
        } catch (RuntimeException $rethrownException) {
        }

        self::assertSame($exception, $rethrownException ?? null);
    }

    public function testAssertThrownExceptionSucceeds(): void
    {
        $this->safeCall(static function (): never {
            throw new RuntimeException('some-message', 1, new InvalidArgumentException());
        });

        $this->assertThrownException(
            RuntimeException::class,
            1,
            InvalidArgumentException::class,
            'some-message'
        );
        $this->checkThrownExceptionAssertion();
    }

    /**
     * @param class-string<\Throwable> $appExceptionClass
     */
    #[TestWith(['App\Exception\SomeExceptionWithCode', 1, 1])]
    #[TestWith(['App\Exception\SomeExceptionWithoutCode', 0, null])]
    public function testAssertThrownExceptionSucceedsForAnAppException(
        string $appExceptionClass,
        int $code,
        ?int $expectedCode,
    ): void {
        \class_alias(RuntimeException::class, $appExceptionClass);
        $this->safeCall(static fn(): never => throw new RuntimeException('some-message', $code));

        $this->assertThrownException($appExceptionClass, $expectedCode);
    }

    public function testAssertThrownExceptionSucceedsWithoutTheCode(): void
    {
        $this->safeCall(static function (): never {
            throw new RuntimeException('some-message', 1);
        });

        $this->assertThrownException(RuntimeException::class);
    }

    public function testCheckThrownExceptionAssertionFailsWhenTheExceptionIsNotAsserted(): void
    {
        $this->safeCall(static function (): never {
            throw new LogicException('some-message');
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'ExceptionTrait::safeCall() must be followed by ExceptionTrait::assertThrownException()'
        );

        $this->checkThrownExceptionAssertion();
    }

    public function testSafeCallRethrowsAFailedAssertion(): void
    {
        try {
            $this->safeCall(static fn(): never => self::fail('some-failure'));
        } catch (AssertionFailedError $exception) {
        }

        self::assertSame('some-failure', isset($exception) ? $exception->getMessage() : null);
        self::assertNull($this->thrownException);
        $this->checkThrownExceptionAssertion();
    }
}
