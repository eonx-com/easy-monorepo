<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Decoder;

use EonX\EasyApiToken\Tests\Stub\Decoder\QueryParamDecoderStub;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;

final class AbstractDecoderTest extends AbstractUnitTestCase
{
    public function testGetNameReturnsClassByDefault(): void
    {
        self::assertSame(QueryParamDecoderStub::class, new QueryParamDecoderStub()->getName());
    }

    public function testGetNameReturnsGivenName(): void
    {
        self::assertSame('custom', new QueryParamDecoderStub('custom')->getName());
    }

    public function testGetQueryParamReturnsNullWhenParamIsMissing(): void
    {
        $result = new QueryParamDecoderStub()
            ->decode($this->createRequest(null, ['another' => 'some-key']));

        self::assertNull($result);
    }

    public function testGetQueryParamReturnsValue(): void
    {
        $result = new QueryParamDecoderStub()
            ->decode($this->createRequest(null, ['api_key' => 'some-key']));

        self::assertSame('some-key', $result?->getOriginalToken());
    }
}
