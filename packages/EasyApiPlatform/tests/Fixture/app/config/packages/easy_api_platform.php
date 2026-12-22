<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\Enum\ErrorCode;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;

return static function (ContainerConfigurator $containerConfigurator): void {
    if (\in_array(
        $containerConfigurator->env(),
        [
            'default_config',
            'easy_error_handler_not_installed',
            'easy_error_handler_not_installed_with_its_option',
            'no_easy_error_handler_bundle',
        ],
        true
    )) {
        return;
    }

    $containerConfigurator->extension('easy_api_platform', [
        'easy_error_handler' => [
            'custom_serializer_exceptions' => [
                [
                    'class' => UnexpectedValueException::class,
                    'message_pattern' => '/Custom message from custom IsbnNormalizer./',
                    'violation_message' => 'violations.not_encodable',
                ],
            ],
            'validation_error_code' => ErrorCode::ValidationError,
        ],
    ]);
};
