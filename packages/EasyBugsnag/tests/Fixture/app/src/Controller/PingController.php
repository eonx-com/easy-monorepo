<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('/ping')]
final readonly class PingController
{
    public function __invoke(): Response
    {
        return new Response();
    }
}
