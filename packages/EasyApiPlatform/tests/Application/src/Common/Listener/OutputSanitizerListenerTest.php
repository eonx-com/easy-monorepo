<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\src\Common\Listener;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\CustomPaginator\ApiResource\Category;

final class OutputSanitizerListenerTest extends AbstractApplicationTestCase
{
    public function testItSucceeds(): void
    {
        self::setUpClient(['environment' => 'enable_output_sanitizer']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $category = new Category()
            ->setTitle('<Some category>');
        $entityManager->persist($category);
        $entityManager->flush();

        $response = self::request('GET', '/categories/' . $category->getId());

        $responseData = self::getResponseData($response);

        self::assertSame('&lt;Some category&gt;', $responseData['title']);
    }

    public function testItSucceedsAndDoesNothingWhenDisabled(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $title = '<Some category>';
        $category = new Category()
            ->setTitle($title);
        $entityManager->persist($category);
        $entityManager->flush();

        $response = self::request('GET', '/categories/' . $category->getId());

        $responseData = self::getResponseData($response);

        self::assertSame($title, $responseData['title']);
    }

    public function testItSucceedsAndDoesNothingWhenResponseIsNotJson(): void
    {
        self::setUpClient(['environment' => 'enable_output_sanitizer']);

        $response = self::request('GET', '/output-sanitizer/html');

        self::assertSame('<p>Some text</p>', $response->getContent());
    }

    public function testItSucceedsAndDoesNothingWhenResponseIsStreamed(): void
    {
        self::setUpClient(['environment' => 'enable_output_sanitizer']);

        $response = self::request('GET', '/output-sanitizer/streamed-json');

        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame('{"title":"<Some title>"}', self::$client->getInternalResponse()->getContent());
    }

    public function testItSucceedsAndDoesNothingWhenSubRequest(): void
    {
        self::setUpClient(['environment' => 'enable_output_sanitizer']);

        $response = self::request('GET', '/output-sanitizer/html-with-sub-request');

        self::assertSame('{"title":"<Some title>"}', $response->getContent());
    }
}
