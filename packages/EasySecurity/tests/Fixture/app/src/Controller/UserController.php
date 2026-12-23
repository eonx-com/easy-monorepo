<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Controller;

use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final readonly class UserController
{
    public function __construct(
        private SecurityContextResolverInterface $securityContextResolver,
        private TokenStorageInterface $tokenStorage,
    ) {}

    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'context_user' => $this->securityContextResolver->resolveContext()
                ->getUser()
                ?->getUserIdentifier(),
            'symfony_user' => $this->tokenStorage->getToken()
                ?->getUserIdentifier(),
        ]);
    }
}
