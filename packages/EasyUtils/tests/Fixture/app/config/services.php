<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyUtils\Tests\Fixture\App\Enum\ThemeColor;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->parameters()
        ->set('build_token', '%env(for_build:EASY_UTILS_TEST_BUILD_TOKEN)%')
        ->set('theme_color', \sprintf('%%env(nullable_enum:%s:EASY_UTILS_TEST_THEME_COLOR)%%', ThemeColor::class));
};
