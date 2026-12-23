<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Provider;

use EonX\EasyDecision\Decision\ValueDecision;
use EonX\EasyDecision\Exception\InvalidArgumentException;
use EonX\EasyDecision\Exception\MissingValueIndexException;
use EonX\EasyDecision\ExpressionLanguage\ExpressionLanguageInterface;
use EonX\EasyDecision\Provider\ValueExpressionFunctionProvider;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class ValueExpressionFunctionProviderTest extends AbstractUnitTestCase
{
    public function testDivideThrowsExceptionWhenDivisorIsZero(): void
    {
        $expressionLanguage = $this->createExpressionLanguageWithFunctions();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot divide by 0');

        $expressionLanguage->evaluate('divide(0)', [
            'value' => 12,
        ]);
    }

    #[TestWith(['add(4)', 16])]
    #[TestWith(['divide(4)', 3])]
    #[TestWith(['divide(5)', 2.4])]
    #[TestWith(['if(equal(value, "12")).then(multiply(2)).else(divide(2))', 6])]
    #[TestWith(['if(equal(value, 12)).then(multiply(2)).else(divide(2))', 24])]
    #[TestWith(['if(value > 100).then(0)', 12])]
    #[TestWith(['multiply(4)', 48])]
    #[TestWith(['subtract(4)', 8])]
    public function testFunctionsReturnExpectedOutput(string $expression, int|float $expectedOutput): void
    {
        $decision = new ValueDecision()
            ->addRule(self::createLanguageRule($expression));
        $decision->setExpressionLanguage($this->createExpressionLanguageWithFunctions());

        $output = $decision->make([
            'value' => 12,
        ]);

        self::assertSame($expectedOutput, $output);
    }

    #[TestWith(['add(1)'])]
    #[TestWith(['divide(1)'])]
    #[TestWith(['if(true)'])]
    #[TestWith(['multiply(1)'])]
    #[TestWith(['subtract(1)'])]
    public function testFunctionsThrowExceptionWhenValueIsMissing(string $expression): void
    {
        $expressionLanguage = $this->createExpressionLanguageWithFunctions();

        $this->expectException(MissingValueIndexException::class);
        $this->expectExceptionMessage('Missing "value" in input');

        $expressionLanguage->evaluate($expression);
    }

    private function createExpressionLanguageWithFunctions(): ExpressionLanguageInterface
    {
        return $this->createExpressionLanguage()
            ->addFunctions(new ValueExpressionFunctionProvider()->getFunctions());
    }
}
