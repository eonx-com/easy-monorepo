<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\ExpressionLanguage;

use EonX\EasyDecision\Exception\ExpressionLanguageLockedException;
use EonX\EasyDecision\Exception\InvalidExpressionException;
use EonX\EasyDecision\ExpressionFunction\ExpressionFunction;
use EonX\EasyDecision\ExpressionLanguage\ExpressionLanguage;
use EonX\EasyDecision\ExpressionLanguage\ExpressionLanguageInterface;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\ExpressionLanguage\ExpressionFunction as BaseExpressionFunction;
use Symfony\Component\ExpressionLanguage\SyntaxError;

final class ExpressionLanguageTest extends AbstractUnitTestCase
{
    use ExceptionTrait;

    private static string $expression = '(max(1,2,3,4,5,6) + min(6,5,4,3,2,1) + 3) / (2 - input)';

    /**
     * @see testExpressionLanguageLocked
     */
    public static function provideMethodsThatChangeExpressionLanguage(): iterable
    {
        yield 'addFunction' => [
            'method' => 'addFunction',
            'argument' => new ExpressionFunction('some-function', 'strtoupper'),
        ];

        yield 'addFunctions' => [
            'method' => 'addFunctions',
            'argument' => [new ExpressionFunction('some-function', 'strtoupper')],
        ];

        yield 'removeFunction' => [
            'method' => 'removeFunction',
            'argument' => 'max',
        ];

        yield 'removeFunctions' => [
            'method' => 'removeFunctions',
            'argument' => ['max'],
        ];

        yield 'setCache' => [
            'method' => 'setCache',
            'argument' => new ArrayAdapter(),
        ];
    }

    public function testAddRemoveFunctions(): void
    {
        $function = new ExpressionFunction('my-function', function (): void {}, 'my-description');

        $expressionLanguage = $this->getExpressionLanguage()
            ->setCache(new ArrayAdapter());

        $expressionLanguage->addFunction($function);
        $expressionLanguage->removeFunction('min');
        $expressionLanguage->removeFunctions(['do-not-exist']);

        $functions = $expressionLanguage->getFunctions();

        self::assertCount(2, $functions);
        self::assertEquals('max', $functions[0]->getName());
        self::assertEquals('my-function', $functions[1]->getName());
        self::assertEquals('my-description', $functions[1]->getDescription());
    }

    public function testEvaluateSavesParsedExpressionInCache(): void
    {
        $cache = new ArrayAdapter();
        $expressionLanguage = $this->getExpressionLanguage()
            ->setCache($cache);

        $expressionLanguage->evaluate('max(1, 2)');

        $cacheKeys = \array_keys($cache->getValues());
        self::assertCount(1, $cacheKeys);
        self::assertTrue($cache->hasItem($cacheKeys[0]));
    }

    #[DataProvider('provideMethodsThatChangeExpressionLanguage')]
    public function testExpressionLanguageLocked(string $method, mixed $argument): void
    {
        $expressionLanguage = $this->getExpressionLanguage();
        $expressionLanguage->evaluate('max(1, 2)');

        $this->expectException(ExpressionLanguageLockedException::class);
        $this->expectExceptionMessage(\sprintf(
            'Cannot call "%s::%s" when expression language locked',
            ExpressionLanguage::class,
            $method
        ));

        $expressionLanguage->{$method}($argument);
    }

    public function testGetFunctions(): void
    {
        $functions = $this->getExpressionLanguage()
            ->getFunctions();

        self::assertCount(2, $functions);
        self::assertEquals('min', $functions[0]->getName());
        self::assertEquals('max', $functions[1]->getName());
    }

    public function testRemoveFunctions(): void
    {
        $expressionLanguage = $this->getExpressionLanguage()
            ->removeFunctions(['min', 'max']);

        self::assertSame([], $expressionLanguage->getFunctions());
    }

    public function testValidateInvalidExpression(): void
    {
        $expressionLanguage = $this->getExpressionLanguage();

        $this->safeCall(static fn(): bool => $expressionLanguage->validate('value + 1', ['some-name']));

        $this->assertThrownException(
            InvalidExpressionException::class,
            0,
            SyntaxError::class,
            'Variable "value" is not valid around position 1 for expression `value + 1`.'
        );
    }

    public function testValidateValidExpression(): void
    {
        self::assertTrue($this->getExpressionLanguage()->validate(self::$expression, ['input']));
    }

    private function getExpressionLanguage(): ExpressionLanguageInterface
    {
        $expressionLanguage = new ExpressionLanguage();
        $expressionLanguage->addFunctions([
            new ExpressionFunction('min', BaseExpressionFunction::fromPhp('min')->getEvaluator()),
            new ExpressionFunction('max', BaseExpressionFunction::fromPhp('max')->getEvaluator()),
        ]);

        return $expressionLanguage;
    }
}
