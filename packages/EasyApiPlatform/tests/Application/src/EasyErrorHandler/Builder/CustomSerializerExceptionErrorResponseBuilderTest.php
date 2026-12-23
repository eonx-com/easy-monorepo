<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\EasyErrorHandler\Builder;

use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;

final class CustomSerializerExceptionErrorResponseBuilderTest extends AbstractApplicationTestCase
{
    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/custom_serializer_exception_with_path
     */
    public function testItBuildsViolationForPathOfException(): void
    {
        self::setUpClient(['environment' => 'custom_serializer_exception_with_path']);

        $response = self::request('POST', '/books', [
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'publishedAt' => 'some invalid date',
                'title' => 'some title',
                'weight' => 11,
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['publishedAt' => ['This value is not a valid date/time.']],
            self::getResponseData($response)['custom_violations']
        );
    }
}
