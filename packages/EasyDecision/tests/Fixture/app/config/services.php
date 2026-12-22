<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDecision\ExpressionLanguage\ExpressionLanguageInterface;
use EonX\EasyDecision\Factory\ExpressionLanguageRuleFactoryInterface;
use EonX\EasyDecision\Rule\ExpressionLanguageRule;
use EonX\EasyTest\Messenger\Factory\InMemoryPersistentTransportFactory;
use Psr\Log\NullLogger;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autoconfigure()
        ->autowire();

    $services->load('EonX\\EasyDecision\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Kernel',
            '../src/Message',
        ]);

    $services->set('some_expression_rule', ExpressionLanguageRule::class)
        ->factory([service(ExpressionLanguageRuleFactoryInterface::class), 'create'])
        ->args(['add(10)']);

    $services->alias('some_expression_language', ExpressionLanguageInterface::class)
        ->public();

    $services->set(InMemoryPersistentTransportFactory::class);

    $services->set('logger', NullLogger::class);
};
