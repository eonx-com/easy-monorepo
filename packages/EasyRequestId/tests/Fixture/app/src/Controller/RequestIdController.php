<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Twig\Environment;

#[AsController]
final readonly class RequestIdController
{
    public function __construct(
        private Environment $twig,
    ) {}

    public function __invoke(): Response
    {
        return new Response($this->twig->render('request_id.txt.twig'));
    }
}
