<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\App\Controller;

use Bugsnag\Client;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('/notify')]
final readonly class NotifyController
{
    public function __construct(
        private Client $client,
    ) {}

    public function __invoke(): Response
    {
        $this->client->notifyError('Some error', 'Some message');

        return new Response();
    }
}
