<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Bugsnag\Ignorer;

use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\BugsnagExceptionIgnorer\Helper\IgnorerHelper;
use Symfony\Component\Serializer\Exception\NotEncodableValueException;

final class ApiPlatformBugsnagExceptionIgnorerTest extends AbstractApplicationTestCase
{
    public function testItDoesNotReportMisformattedRequestToBugsnag(): void
    {
        self::$client->catchExceptions(false);

        try {
            self::request('POST', '/books', [
                'headers' => [
                    'content-type' => 'application/json',
                ],
                'body' => '{"title": ',
            ]);

            self::fail('NotEncodableValueException was not thrown.');
        } catch (NotEncodableValueException $exception) {
            self::assertTrue(self::getService(IgnorerHelper::class)->isIgnored($exception));
        }
    }
}
