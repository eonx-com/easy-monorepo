<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\App\Controller;

use EonX\EasySwoole\Caching\Helper\CacheTableHelper;
use EonX\EasySwoole\Common\Enum\RequestAttribute;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ResponseController
{
    #[Route('/buffered-output')]
    public function bufferedOutput(): Response
    {
        echo 'Echoed. ';

        return new Response('Returned.');
    }

    #[Route('/cache-table')]
    public function cacheTable(): Response
    {
        /** @var \OpenSwoole\Table $table */
        $table = CacheTableHelper::get('some_table');
        $countBefore = \count($table);
        $table->set('expired_key', ['expiry' => \time() - 1]);

        return new JsonResponse(['before' => $countBefore, 'after' => \count($table)]);
    }

    #[Route('/cookies')]
    public function cookies(): Response
    {
        $response = new Response();
        $response->headers->setCookie(new Cookie(
            name: 'encoded',
            value: 'a:b',
            expire: 4102444800,
            path: '/some-path',
            domain: 'example.com',
            secure: true,
            httpOnly: true,
            sameSite: Cookie::SAMESITE_STRICT
        ));
        $response->headers->setCookie(new Cookie(
            name: 'raw',
            value: 'a:b',
            httpOnly: false,
            raw: true,
            sameSite: null
        ));

        return $response;
    }

    #[Route('/file')]
    public function file(): Response
    {
        return new BinaryFileResponse(__DIR__ . '/../../page/file.txt');
    }

    #[Route('/headers')]
    public function headers(): Response
    {
        return new Response(headers: [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Some-Header' => ['first', 'second'],
        ]);
    }

    #[Route('/request')]
    public function request(Request $request): Response
    {
        /** @var \Carbon\CarbonImmutable $startTime */
        $startTime = $request->attributes->get(RequestAttribute::EasySwooleRequestStartTime->value);

        return new JsonResponse([
            'content' => $request->request->all(),
            'isEasySwooleEnabled' => $request->attributes->get(RequestAttribute::EasySwooleEnabled->value),
            'method' => $request->getMethod(),
            'query' => $request->query->all(),
            'startTimeZone' => $startTime->getTimezone()
                ->getName(),
            'workerId' => $request->attributes->get(RequestAttribute::EasySwooleWorkerId->value),
        ]);
    }

    #[Route('/some-text')]
    public function someText(): Response
    {
        return new Response('Some long text.');
    }

    #[Route('/streamed')]
    public function streamed(): Response
    {
        echo 'Echoed. ';

        return new StreamedResponse(static function (): void {
            echo 'Streamed.';
        });
    }
}
