<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CookieController
{
    #[Route('/cookies')]
    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse($request->cookies->all(), headers: [
            'referrer-policy' => 'no-referrer',
        ]);
    }
}
