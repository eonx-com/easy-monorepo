<?php
declare(strict_types=1);

namespace EonX\EasySecurity\SymfonySecurity\Provider;

use BackedEnum;
use EonX\EasySecurity\SymfonySecurity\Exception\RoleConstantNotFoundException;
use LogicException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\ExpressionLanguage\ExpressionFunction;
use Symfony\Component\ExpressionLanguage\ExpressionFunctionProviderInterface;
use Throwable;

final class RoleExpressionFunctionProvider implements ExpressionFunctionProviderInterface
{
    /**
     * @var string[]
     */
    private array $cached = [];

    /**
     * @param string[] $locations
     */
    public function __construct(
        private readonly array $locations,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @return \Symfony\Component\ExpressionLanguage\ExpressionFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new ExpressionFunction(
                'role',
                // The value is resolved at runtime, so the function cannot be compiled. A compiler that throws
                // makes Symfony's CompiledExpressionLanguage call the evaluator instead (Symfony 8.2+)
                static function (): never {
                    throw new LogicException('The "role" expression function cannot be compiled.');
                },
                function ($params, string $role): string {
                    if (isset($this->cached[$role])) {
                        return $this->cached[$role];
                    }

                    foreach ($this->locations as $location) {
                        $constant = \sprintf('%s::%s', $location, $role);

                        try {
                            /** @var string|\BackedEnum $value */
                            $value = \constant($constant);

                            if ($value instanceof BackedEnum) {
                                $value = (string) $value->value;
                            }

                            $this->cached[$role] = $value;

                            return $this->cached[$role];
                        } catch (Throwable) {
                            $this->logger->info(\sprintf('Constant "%s" not found', $constant));
                        }
                    }

                    throw new RoleConstantNotFoundException(
                        \sprintf('Constant for role "%s" not found', $role)
                    );
                }
            ),
        ];
    }
}
