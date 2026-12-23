<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\OutputSanitizer\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class OutputSanitizerController
{
    public function __construct(
        private HttpKernelInterface $httpKernel,
    ) {}

    #[Route('/output-sanitizer/html')]
    public function html(): Response
    {
        return new Response('<p>Some text</p>', headers: ['Content-Type' => 'text/html']);
    }

    #[Route('/output-sanitizer/html-with-sub-request')]
    public function htmlWithSubRequest(): Response
    {
        $response = $this->httpKernel->handle(
            Request::create('/output-sanitizer/json'),
            HttpKernelInterface::SUB_REQUEST
        );

        return new Response((string) $response->getContent(), headers: ['Content-Type' => 'text/html']);
    }

    #[Route('/output-sanitizer/json')]
    public function json(): Response
    {
        return new Response('{"title":"<Some title>"}', headers: ['Content-Type' => 'application/json']);
    }

    #[Route('/output-sanitizer/streamed-json')]
    public function streamedJson(): StreamedJsonResponse
    {
        return new StreamedJsonResponse(['title' => '<Some title>'], encodingOptions: \JSON_THROW_ON_ERROR);
    }
}
