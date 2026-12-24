<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\Factory;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class HeaderHttpMessageFactory implements HttpMessageFactoryInterface
{
    private HttpMessageFactoryInterface $decorated;

    public function __construct()
    {
        $psr17Factory = new Psr17Factory();
        $this->decorated = new PsrHttpFactory($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
    }

    public function createRequest(Request $symfonyRequest): ServerRequestInterface
    {
        return $this->decorated->createRequest($symfonyRequest);
    }

    public function createResponse(Response $symfonyResponse): ResponseInterface
    {
        return $this->decorated->createResponse($symfonyResponse)
            ->withHeader('X-Some-Header', 'some-value');
    }
}
