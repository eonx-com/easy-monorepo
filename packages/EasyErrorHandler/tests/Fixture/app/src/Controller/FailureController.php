<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\Controller;

use DomainException;
use EonX\EasyErrorHandler\Common\Exception\BadRequestException;
use EonX\EasyErrorHandler\Common\Exception\ConflictException;
use EonX\EasyErrorHandler\Common\Exception\ErrorException;
use EonX\EasyErrorHandler\Common\Exception\ForbiddenException;
use EonX\EasyErrorHandler\Common\Exception\NotFoundException;
use EonX\EasyErrorHandler\Common\Exception\UnauthorizedException;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\DummyException;
use EonX\EasyErrorHandler\Tests\Stub\Exception\ValidationExceptionStub;
use EonX\EasyUtils\Common\Enum\HttpStatusCode;
use LengthException;
use OverflowException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class FailureController
{
    public function __invoke(string $name): Response
    {
        throw match ($name) {
            'accepted' => new BaseExceptionStub('Some accepted')
                ->setStatusCode(HttpStatusCode::Accepted),
            'bad-request' => new class ('Some bad request') extends BadRequestException {},
            'conflict' => new class ('Some conflict') extends ConflictException {},
            'domain' => new DomainException('Some domain error'),
            'dummy' => new DummyException('Some dummy error'),
            'error' => new class ('Some error') extends ErrorException {},
            'forbidden' => new class ('Some forbidden') extends ForbiddenException {},
            'length' => new LengthException('Some length error'),
            'not-found' => new class ('Some not found') extends NotFoundException {},
            'overflow' => new OverflowException('Some overflow error'),
            'skip-translation' => new BaseExceptionStub('some.exception_message')
                ->setUserMessage('some.user_message')
                ->skipTranslation(true),
            'translatable' => new BaseExceptionStub('some.exception_message', 12)
                ->setMessageParams(['%param%' => 'some-param'])
                ->setStatusCode(HttpStatusCode::PaymentRequired)
                ->setSubCode(34)
                ->setUserMessage('some.user_message')
                ->setUserMessageParams(['%param%' => 'some-user-param']),
            'unauthorized' => new class ('Some unauthorized') extends UnauthorizedException {},
            'validation' => new ValidationExceptionStub('Some validation')
                ->setErrors([
                    'some-field' => ['Some violation'],
                    'another-field' => ['Another violation'],
                ]),
            default => new RuntimeException('Some internal message', 56),
        };
    }
}
