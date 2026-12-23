<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\SymfonySecurity\Provider;

use EonX\EasySecurity\SymfonySecurity\Exception\RoleConstantNotFoundException;
use EonX\EasySecurity\SymfonySecurity\Provider\RoleExpressionFunctionProvider;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherRole;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomeRole;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresMethod;
use Symfony\Component\ExpressionLanguage\CompiledExpressionLanguage;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

final class RoleExpressionFunctionProviderTest extends AbstractUnitTestCase
{
    public const string ROLE_VALID = 'role';

    #[RequiresMethod(CompiledExpressionLanguage::class, 'dumpCompiled')]
    public function testRoleExpressionFunctionEvaluatedWithCompiledExpressionLanguage(): void
    {
        $expression = 'role("ROLE_VALID")';
        $expressionLanguage = new ExpressionLanguage(null, [new RoleExpressionFunctionProvider([self::class])]);
        $file = \tempnam(\sys_get_temp_dir(), 'easy_security_compiled_expressions_');
        self::assertIsString($file);

        try {
            $dumper = new CompiledExpressionLanguage($expressionLanguage);
            $compiledCode = $dumper->dumpCompiled([$expression]);
            \file_put_contents($file, $compiledCode);
            $compiledExpressionLanguage = new CompiledExpressionLanguage($expressionLanguage, $file);

            $result = $compiledExpressionLanguage->evaluate($expression);
        } finally {
            \unlink($file);
        }

        self::assertStringContainsString("['evaluator']", $compiledCode);
        self::assertSame('role', $result);
    }

    public function testRoleExpressionFunctionFoundWithConstant(): void
    {
        $function = new RoleExpressionFunctionProvider([self::class])->getFunctions()[0];

        $evaluator = $function->getEvaluator();

        $result = $evaluator([], 'ROLE_VALID');
        // Using cached role
        $cachedResult = $evaluator([], 'ROLE_VALID');

        self::assertSame('role', $result);
        self::assertSame('role', $cachedResult);
    }

    public function testRoleExpressionFunctionFoundWithEnum(): void
    {
        $function = new RoleExpressionFunctionProvider([RoleEnum::class])->getFunctions()[0];

        $evaluator = $function->getEvaluator();

        $result = $evaluator([], 'RoleValid');
        // Using cached role
        $cachedResult = $evaluator([], 'RoleValid');

        self::assertSame(RoleEnum::RoleValid->value, $result);
        self::assertSame(RoleEnum::RoleValid->value, $cachedResult);
    }

    public function testRoleExpressionFunctionNotFoundWithConstant(): void
    {
        $this->expectException(RoleConstantNotFoundException::class);

        $function = new RoleExpressionFunctionProvider([self::class])->getFunctions()[0];
        $function->getEvaluator()([], 'ROLE_INVALID');
    }

    public function testRoleExpressionFunctionNotFoundWithEnum(): void
    {
        $this->expectException(RoleConstantNotFoundException::class);

        $function = new RoleExpressionFunctionProvider([RoleEnum::class])->getFunctions()[0];
        $function->getEvaluator()([], 'RoleInvalid');
    }

    public function testRoleExpressionFunctionReturnsEachRole(): void
    {
        $evaluator = new RoleExpressionFunctionProvider([SomeRole::class, AnotherRole::class])
            ->getFunctions()[0]
            ->getEvaluator();

        $results = [
            $evaluator([], 'Manager'),
            $evaluator([], 'Viewer'),
            $evaluator([], 'Manager'),
            $evaluator([], 'Viewer'),
        ];

        self::assertSame(['some:manager', 'some:viewer', 'some:manager', 'some:viewer'], $results);
    }
}

enum RoleEnum: string
{
    case RoleValid = 'role';
}
