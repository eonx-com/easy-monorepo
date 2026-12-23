<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Fixture\App\Controller;

use EonX\EasyApiToken\Common\Factory\ApiTokenDecoderFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class TokenController
{
    public function __construct(
        private ApiTokenDecoderFactoryInterface $decoderFactory,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $token = $this->decoderFactory->build()
            ->decode($request);

        return JsonResponse::fromJsonString((string) \json_encode($token?->getPayload()));
    }
}
