<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\SymfonySecurity\Provider;

use EonX\EasySecurity\SymfonySecurity\Exception\PermissionConstantNotFoundException;
use EonX\EasySecurity\SymfonySecurity\Provider\PermissionExpressionFunctionProvider;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherPermission;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomePermission;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresMethod;
use Symfony\Component\ExpressionLanguage\CompiledExpressionLanguage;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

final class PermissionExpressionFunctionProviderTest extends AbstractUnitTestCase
{
    public const string PERMISSION_VALID = 'permission';

    #[RequiresMethod(CompiledExpressionLanguage::class, 'dumpCompiled')]
    public function testPermissionExpressionFunctionEvaluatedWithCompiledExpressionLanguage(): void
    {
        $expression = 'permission("PERMISSION_VALID")';
        $expressionLanguage = new ExpressionLanguage(null, [new PermissionExpressionFunctionProvider([self::class])]);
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
        self::assertSame('permission', $result);
    }

    public function testPermissionExpressionFunctionFoundWithConstant(): void
    {
        $function = new PermissionExpressionFunctionProvider([self::class])->getFunctions()[0];

        $evaluator = $function->getEvaluator();

        $result = $evaluator([], 'PERMISSION_VALID');
        // Using cached permission
        $cachedResult = $evaluator([], 'PERMISSION_VALID');

        self::assertSame('permission', $result);
        self::assertSame('permission', $cachedResult);
    }

    public function testPermissionExpressionFunctionFoundWithEnum(): void
    {
        $function = new PermissionExpressionFunctionProvider([PermissionEnum::class])->getFunctions()[0];

        $evaluator = $function->getEvaluator();

        $result = $evaluator([], 'PermissionValid');
        // Using cached permission
        $cachedResult = $evaluator([], 'PermissionValid');

        self::assertSame(PermissionEnum::PermissionValid->value, $result);
        self::assertSame(PermissionEnum::PermissionValid->value, $cachedResult);
    }

    public function testPermissionExpressionFunctionNotFoundWithConstant(): void
    {
        $this->expectException(PermissionConstantNotFoundException::class);

        $function = new PermissionExpressionFunctionProvider([self::class])->getFunctions()[0];
        $function->getEvaluator()([], 'PERMISSION_INVALID');
    }

    public function testPermissionExpressionFunctionNotFoundWithEnum(): void
    {
        $this->expectException(PermissionConstantNotFoundException::class);

        $function = new PermissionExpressionFunctionProvider([PermissionEnum::class])->getFunctions()[0];
        $function->getEvaluator()([], 'PermissionInvalid');
    }

    public function testPermissionExpressionFunctionReturnsEachPermission(): void
    {
        $evaluator = new PermissionExpressionFunctionProvider([SomePermission::class, AnotherPermission::class])
            ->getFunctions()[0]
            ->getEvaluator();

        $results = [
            $evaluator([], 'DocumentRead'),
            $evaluator([], 'ReportRead'),
            $evaluator([], 'DocumentRead'),
            $evaluator([], 'ReportRead'),
        ];

        self::assertSame(['document:read', 'report:read', 'document:read', 'report:read'], $results);
    }
}

enum PermissionEnum: string
{
    case PermissionValid = 'permission';
}
