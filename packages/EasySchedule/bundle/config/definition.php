<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->booleanNode('clear_entity_manager_on_command_execution')
                ->info('Clear all Doctrine managers after each scheduled command runs. '
                    . 'Requires Doctrine Persistence.')
                ->defaultFalse()
            ->end()
        ->end();
};
