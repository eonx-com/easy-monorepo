<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[AsController]
final readonly class SubRequestController
{
    public function __construct(
        private HttpKernelInterface $httpKernel,
    ) {}

    public function __invoke(): Response
    {
        $request = Request::create(
            uri: '/request-id',
            server: [
                'HTTP_X_CORRELATION_ID' => 'sub-request-correlation-id',
                'HTTP_X_REQUEST_ID' => 'sub-request-request-id',
            ]
        );

        return $this->httpKernel->handle($request, HttpKernelInterface::SUB_REQUEST);
    }
}
