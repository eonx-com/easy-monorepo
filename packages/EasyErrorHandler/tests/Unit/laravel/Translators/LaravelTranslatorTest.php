<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel\Translators;

use EonX\EasyErrorHandler\Common\Translator\TranslatorInterface;
use EonX\EasyErrorHandler\Tests\Unit\Laravel\AbstractLaravelTestCase;

final class LaravelTranslatorTest extends AbstractLaravelTestCase
{
    public function testTransPassesParametersAndLocaleToPackageTranslation(): void
    {
        $app = $this->getApplication();
        /** @var \Illuminate\Translation\Translator $translator */
        $translator = $app->make('translator');
        $translator->addLines(['exceptions.some_key' => 'Some message with :param'], 'en', 'easy-error-handler');
        $translator->addLines(['exceptions.some_key' => 'Un message avec :param'], 'fr', 'easy-error-handler');
        $sut = $app->make(TranslatorInterface::class);

        $result = $sut->trans('exceptions.some_key', ['param' => 'some-param'], 'fr');

        self::assertSame('Un message avec some-param', $result);
    }
}
