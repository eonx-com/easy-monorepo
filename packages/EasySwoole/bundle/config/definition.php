<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\String\UnicodeString;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('access_log')
                ->info('Configures the access log, written at debug level after each response.')
                ->canBeDisabled('Set to false to stop writing the access log.')
                ->children()
                    ->arrayNode('do_not_log_paths')
                        ->info('Request paths that are not written to the access log. A leading slash is added.')
                        ->beforeNormalization()
                            ->always(static function ($value): array {
                                $value ??= [];

                                return \array_map(
                                    static fn($mapValue): string => new UnicodeString((string) $mapValue)
                                        ->ensureStart('/')
                                        ->toString(),
                                    \is_array($value) ? $value : [$value]
                                );
                            })
                        ->end()
                        ->stringPrototype()->end()
                    ->end()
                    ->booleanNode('log_query_string')
                        ->defaultFalse()
                        ->info('Add the query string to access log lines. '
                            . 'Query strings can hold tokens and personal data')
                    ->end()
                    ->stringNode('timezone')
                        ->info('Timezone of the access log dates. Only when Monolog is installed.')
                        ->defaultValue('UTC')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('doctrine')
                ->info('Configures the Doctrine state checks and resets. Only when Doctrine Persistence is installed.')
                ->canBeDisabled('Set to false to stop checking and resetting the Doctrine managers between requests.')
                ->children()
                    ->booleanNode('reset_dbal_connections')
                        ->info('Close the connection of each entity manager after each request. '
                            . 'When false, the managers are only cleared.')
                        ->defaultTrue()
                    ->end()
                    ->arrayNode('coroutine_pdo')
                        ->info('Configures the pools of coroutine PDO connections for the Doctrine DBAL connections.')
                        ->canBeEnabled('Set to true to use pools of coroutine PDO connections for Doctrine DBAL.')
                        ->children()
                            ->booleanNode('default_heartbeat')
                                ->info('Every 3 seconds, check one pooled connection and close it if idle or broken. '
                                    . 'A connection can override it in its driver options.')
                                ->defaultTrue()
                            ->end()
                            ->floatNode('default_max_idle_time')
                                ->info('Seconds a pooled connection stays unused before the heartbeat closes it. '
                                    . 'A connection can override it in its driver options.')
                                ->defaultValue(60.0)
                            ->end()
                            ->integerNode('default_pool_size')
                                ->info('Maximum number of PDO connections in a pool. '
                                    . 'A connection can override it in its driver options.')
                                ->defaultValue(10)
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('easy_admin')
                ->info('Configures the EasyAdmin integration. Only when EasyAdmin is installed.')
                ->canBeDisabled('Set to false to stop setting the EasyAdmin context as Twig global on each request.')
            ->end()
            ->arrayNode('easy_batch')
                ->info('Configures the EasyBatch integration.')
                ->canBeDisabled('Set to false to stop the EasyBatch integration.')
                ->children()
                    ->booleanNode('reset_batch_processor')
                        ->info('Reset the batch processor after each request. Only when EasyBatch is installed.')
                        ->defaultTrue()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('easy_bugsnag')
                ->info('Configures the EasyBugsnag integration. Only when EasyBugsnag is installed.')
                ->canBeDisabled('Set to false to stop adding the Swoole worker ID to Bugsnag reports.')
            ->end()
            ->arrayNode('easy_encryption')
                ->info('Configures the EasyEncryption integration. Only when EasyEncryption is installed.')
                ->canBeDisabled('Set to false to stop initializing the AWS CloudHSM encryptor when a worker starts.')
            ->end()
            ->arrayNode('easy_logging')
                ->info('Configures the EasyLogging integration. Only when EasyLogging is installed.')
                ->canBeDisabled('Set to false to stop adding the Swoole worker ID to the log record context.')
            ->end()
            ->arrayNode('request_limits')
                ->info('Marks the application state as compromised after a random number of requests.')
                ->canBeDisabled('Set to false to stop limiting the number of requests a worker handles.')
                ->children()
                    ->integerNode('min')
                        ->info('Lowest value of the random request limit.')
                        ->defaultValue(5000)
                    ->end()
                    ->integerNode('max')
                        ->info('Highest value of the random request limit.')
                        ->defaultValue(10000)
                    ->end()
                ->end()
            ->end()
            ->arrayNode('reset_services')
                ->info('Configures the reset of the Symfony services with the application state.')
                ->canBeDisabled('Set to false to stop resetting the Symfony services.')
            ->end()
            ->arrayNode('static_php_files')
                ->info('Configures running PHP files from the allowed directories when their path is requested.')
                ->canBeEnabled('Set to true to run the allowed PHP files when their path is requested.')
                ->children()
                    ->arrayNode('allowed_dirs')
                        ->info('Directories to search for the requested PHP file. Trailing slashes are removed.')
                        ->defaultValue(['%kernel.project_dir%/public'])
                        ->beforeNormalization()
                            ->always(static function ($value): array {
                                $value ??= [];

                                // Remove trailing slashes
                                $dirs = \array_map(static function ($mapValue): string {
                                    $dir = new UnicodeString((string) $mapValue);

                                    while ($dir->endsWith('/')) {
                                        $dir = $dir->trimSuffix('/');
                                    }

                                    return $dir->toString();
                                }, \is_array($value) ? $value : [$value]);

                                // Filter empty strings
                                $dirs = \array_filter(
                                    $dirs,
                                    static fn(
                                        $filterValue,
                                    ): bool => \is_string($filterValue) && $filterValue !== ''
                                );

                                // Default to public dir if not set
                                return \count($dirs) > 0 ? $dirs : ['%kernel.project_dir%/public'];
                            })
                        ->end()
                        ->stringPrototype()->end()
                    ->end()
                    ->arrayNode('allowed_filenames')
                        ->info('Request paths of PHP files that can run, e.g. "/info.php". Each must end with .php.')
                        ->beforeNormalization()
                            ->always(static function ($value): array {
                                $value ??= [];

                                return \array_map(static function ($mapValue): string {
                                    $phpFile = new UnicodeString((string) $mapValue)->ensureStart('/');

                                    if ($phpFile->endsWith('.php') === false) {
                                        throw new InvalidArgumentException(
                                            \sprintf(
                                                'Only PHP files allowed, %s given',
                                                $phpFile->toString()
                                            )
                                        );
                                    }

                                    return $phpFile->toString();
                                }, \is_array($value) ? $value : [$value]);
                            })
                        ->end()
                        ->stringPrototype()->end()
                    ->end()
                ->end()
            ->end()
        ->end();
};
