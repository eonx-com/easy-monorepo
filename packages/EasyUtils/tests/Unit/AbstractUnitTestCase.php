<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit;

use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Mockery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

abstract class AbstractUnitTestCase extends TestCase
{
    use PrivatePropertyAccessTrait;

    protected function tearDown(): void
    {
        $filesystem = new Filesystem();
        $var = __DIR__ . '/../../var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }

        Mockery::close();

        parent::tearDown();
    }

    /**
     * Symfony 8.1 deprecates ConstraintValidator::initialize() in favour of validateInContext(),
     * which does not exist before Symfony 8.1.
     */
    protected static function validateWithContext(
        ConstraintValidator $validator,
        mixed $value,
        Constraint $constraint,
        ExecutionContextInterface $context,
    ): void {
        if (\method_exists($validator, 'validateInContext')) {
            $validator->validateInContext($value, $constraint, $context);

            return;
        }

        $validator->initialize($context);
        $validator->validate($value, $constraint);
    }

    /**
     * @template TMock of object
     *
     * @param class-string<TMock> $target
     *
     * @return \Mockery\LegacyMockInterface&\Mockery\MockInterface&TMock
     */
    protected function mock(mixed $target, ?callable $expectations = null): object
    {
        /** @var \Mockery\LegacyMockInterface&\Mockery\MockInterface&TMock $mock */
        $mock = Mockery::mock($target);

        if ($expectations !== null) {
            $expectations($mock);
        }

        return $mock;
    }
}
