<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Factory;

use EonX\EasyErrorHandler\Common\Factory\SymfonySerializerErrorResponseFactory;
use EonX\EasyErrorHandler\Common\ValueObject\ErrorResponseData;
use EonX\EasyErrorHandler\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Common\Enum\HttpStatusCode;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Encoder\XmlEncoder;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

final class SymfonySerializerErrorResponseFactoryTest extends AbstractUnitTestCase
{
    /**
     * @see testCreate
     */
    public static function provideCreateData(): iterable
    {
        yield 'Default format' => [
            'request' => new Request(),
            'errorResponseData' => ErrorResponseData::create(['message' => 'yeah']),
            'serializer' => new Serializer([], [new JsonEncoder()]),
            'expectedContent' => '{"message":"yeah"}',
            'errorFormats' => null,
        ];

        $request = new Request();
        $request->setRequestFormat('application/nathan+xml');

        yield 'Xml format' => [
            'request' => $request,
            'errorResponseData' => ErrorResponseData::create(['message' => 'yeah']),
            'serializer' => new Serializer([], [new XmlEncoder()]),
            'expectedContent' => "<?xml version=\"1.0\"?>\n<response><message>yeah</message></response>\n",
            'errorFormats' => [
                'xml' => ['application/nathan+xml'],
            ],
        ];

        $request = new Request();
        $request->setRequestFormat('jsonld');

        yield 'Format with the same mime type' => [
            'request' => $request,
            'errorResponseData' => ErrorResponseData::create(['message' => 'yeah']),
            'serializer' => new Serializer([], [new JsonEncoder(), new XmlEncoder()]),
            'expectedContent' => '{"message":"yeah"}',
            'errorFormats' => [
                'xml' => ['text/xml'],
                'json' => ['application/ld+json'],
            ],
        ];
    }

    #[DataProvider('provideCreateData')]
    public function testCreate(
        Request $request,
        ErrorResponseData $errorResponseData,
        SerializerInterface $serializer,
        string $expectedContent,
        ?array $errorFormats = null,
    ): void {
        $responseFactory = new SymfonySerializerErrorResponseFactory($serializer, $errorFormats);

        $response = $responseFactory->create($request, $errorResponseData);

        self::assertSame($expectedContent, $response->getContent());
    }

    public function testCreateKeepsHeaders(): void
    {
        $responseFactory = new SymfonySerializerErrorResponseFactory(new Serializer([], [new JsonEncoder()]));

        $response = $responseFactory->create(
            new Request(),
            ErrorResponseData::create([], headers: ['X-Some-Header' => 'some-value'])
        );

        self::assertSame('some-value', $response->headers->get('X-Some-Header'));
    }

    public function testCreatePassesStatusCodeToSerializer(): void
    {
        $normalizer = new class implements NormalizerInterface {
            public function getSupportedTypes(?string $format): array
            {
                return ['*' => false];
            }

            public function normalize(mixed $data, ?string $format = null, array $context = []): array
            {
                return ['some_status_code' => $context['statusCode']];
            }

            public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
            {
                return \is_array($data);
            }
        };
        $responseFactory = new SymfonySerializerErrorResponseFactory(
            new Serializer([$normalizer], [new JsonEncoder()])
        );

        $response = $responseFactory->create(new Request(), ErrorResponseData::create([], HttpStatusCode::Conflict));

        self::assertSame('{"some_status_code":409}', $response->getContent());
    }
}
