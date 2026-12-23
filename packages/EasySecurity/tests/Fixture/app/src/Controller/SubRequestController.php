<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Controller;

use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final readonly class SubRequestController
{
    public function __construct(
        private HttpKernelInterface $httpKernel,
        private SecurityContextResolverInterface $securityContextResolver,
    ) {}

    public function __invoke(): JsonResponse
    {
        $this->httpKernel->handle(Request::create('/api/user'), HttpKernelInterface::SUB_REQUEST);

        return new JsonResponse([
            'context_user' => $this->securityContextResolver->resolveContext()
                ->getUser()
                ?->getUserIdentifier(),
        ]);
    }
}
