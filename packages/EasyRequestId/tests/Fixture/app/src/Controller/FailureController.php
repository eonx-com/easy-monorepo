<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\Controller;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class FailureController
{
    public function __invoke(): Response
    {
        throw new RuntimeException('Some failure.');
    }
}
