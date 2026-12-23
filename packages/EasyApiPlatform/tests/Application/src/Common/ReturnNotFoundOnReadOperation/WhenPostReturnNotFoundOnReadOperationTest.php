<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\ReturnNotFoundOnReadOperation;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\ReturnNotFoundOnReadOperation\ApiResource\Question;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class WhenPostReturnNotFoundOnReadOperationTest extends AbstractApplicationTestCase
{
    public function testItFailsWhenSecurityExpressionDeniesAccessToObject(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Question());
        $entityManager->flush();
        self::$client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('Access Denied.');

        self::request(
            'POST',
            '/questions/1/close',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
            ]
        );
    }

    public function testItSucceeds(): void
    {
        $this->initDatabase();

        $response = self::request(
            'POST',
            '/questions/1/mark-as-answered',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
            ]
        );

        self::assertSame(404, $response->getStatusCode());
    }

    public function testItSucceedsWhenOperationHasSecurityExpressionWithObject(): void
    {
        $this->initDatabase();

        $response = self::request(
            'POST',
            '/questions/1/close',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
            ]
        );

        self::assertSame(404, $response->getStatusCode());
    }

    public function testItSucceedsWhenOperationWithoutRead(): void
    {
        $this->initDatabase();

        $response = self::request(
            'POST',
            '/incoming-webhooks/some-value',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
                'json' => [],
            ]
        );

        self::assertSame(204, $response->getStatusCode());
    }

    public function testItSucceedsWhenReturnNotFoundOnReadOperationsIsDisabled(): void
    {
        self::setUpClient(['environment' => 'disable_return_not_found_on_read_operations']);
        $this->initDatabase();

        $response = self::request(
            'POST',
            '/questions/1/mark-as-answered',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
            ]
        );

        self::assertSame(200, $response->getStatusCode());
    }

    public function testItSucceedsWithoutUriVariables(): void
    {
        $this->initDatabase();

        $response = self::request(
            'POST',
            '/questions',
            [
                'headers' => [
                    'content-type' => 'application/json',
                ],
                'json' => [],
            ]
        );

        self::assertSame(201, $response->getStatusCode());
        $responseData = self::getResponseData($response);
        self::assertSame(1, $responseData['id']);
    }
}
