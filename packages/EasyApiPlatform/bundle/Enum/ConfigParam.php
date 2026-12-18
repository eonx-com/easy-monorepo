<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Bundle\Enum;

enum ConfigParam: string
{
    case AdvancedSearchFilterIriFields = 'easy_api_platform.advanced_search_filter.iri_fields';

    case EasyErrorHandlerCustomSerializerExceptions
        = 'easy_api_platform.easy_error_handler_custom_serializer_exceptions';

    case EasyErrorHandlerValidationErrorCode = 'easy_api_platform.easy_error_handler_validation_error_code';

    case RejectExistingResourcesInNestedInputIgnoredResources
        = 'easy_api_platform.reject_existing_resources_in_nested_input.ignored_resources';
}
