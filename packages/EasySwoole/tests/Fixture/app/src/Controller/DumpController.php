<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DumpController
{
    #[Route('/dump-and-die')]
    public function __invoke(): Response
    {
        \swoole_dd('some-value', 'other-value');
    }
}
