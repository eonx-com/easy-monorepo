<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Fixture\App\DataCollector;

use EonX\EasyUtils\Common\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class QueueStatusDataCollector extends AbstractDataCollector
{
    public function collect(Request $request, Response $response, ?Throwable $exception = null): void
    {
        $this->data = [
            'path' => $request->getPathInfo(),
        ];
    }
}
