<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Controller;

use EonX\EasySecurity\Tests\Stub\Entity\ProviderRestrictedStub;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class VoterController
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    #[IsGranted(new Expression('is_granted(permission("DocumentRead"))'))]
    public function permission(): JsonResponse
    {
        return new JsonResponse();
    }

    public function provider(string $providerId): JsonResponse
    {
        return new JsonResponse([
            'granted' => $this->authorizationChecker->isGranted('some-action', new ProviderRestrictedStub($providerId)),
        ]);
    }

    #[IsGranted(new Expression('is_granted(role("Manager"))'))]
    public function role(): JsonResponse
    {
        return new JsonResponse();
    }
}
