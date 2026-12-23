<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\EasyErrorHandler\Builder;

use ApiPlatform\Validator\Exception\ValidationException;
use EonX\EasyApiPlatform\EasyErrorHandler\Builder\ValidationExceptionErrorResponseBuilder;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\ApiResource\Category;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\ApiResource\Chapter;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\ApiResource\Dummy;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

final class ValidationExceptionErrorResponseBuilderTest extends AbstractUnitTestCase
{
    /**
     * @see testItBuildsViolationMessage
     */
    public static function provideViolations(): iterable
    {
        yield 'hint about invalid enum value' => [
            'message' => 'Some message',
            'parameters' => [
                'hint' => 'The data must belong to a backed enumeration of type SomeEnum',
            ],
            'expectedMessage' => 'The value should be a valid choice.',
        ];

        yield 'expected type is resource with collection operation' => [
            'message' => 'This value should be of type ' . Category::class . '.',
            'parameters' => [],
            'expectedMessage' => 'This value should be of type /book-categories IRI.',
        ];

        yield 'expected type is resource without collection operation' => [
            'message' => 'This value should be of type ' . Dummy::class . '.',
            'parameters' => [],
            'expectedMessage' => 'This value should be of type Dummy.',
        ];

        yield 'expected type is resource with URI variables in collection operation' => [
            'message' => 'This value should be of type ' . Chapter::class . '.',
            'parameters' => [],
            'expectedMessage' => 'This value should be of type ' . Chapter::class . '.',
        ];
    }

    #[DataProvider('provideViolations')]
    public function testItBuildsViolationMessage(string $message, array $parameters, string $expectedMessage): void
    {
        $sut = self::getService(ValidationExceptionErrorResponseBuilder::class);
        $exception = new ValidationException(new ConstraintViolationList([
            new ConstraintViolation($message, null, $parameters, null, 'someProperty', null),
        ]));

        $data = $sut->buildData($exception, []);

        self::assertSame(['someProperty' => [$expectedMessage]], $data['custom_violations']);
    }
}
