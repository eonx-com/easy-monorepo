<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\EasyEncryption\Serializer;

use Carbon\CarbonImmutable;
use EonX\EasyActivity\Bundle\Enum\ConfigServiceId;
use EonX\EasyActivity\Common\Serializer\ActivitySubjectDataSerializerInterface;
use EonX\EasyActivity\Common\Serializer\SymfonyActivitySubjectDataSerializer;
use EonX\EasyActivity\EasyEncryption\Serializer\EncryptableFieldMaskingSerializer;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Author;
use EonX\EasyActivity\Tests\Fixture\App\Entity\User;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\SerializerInterface;

final class EncryptableFieldMaskingSerializerTest extends AbstractUnitTestCase
{
    /**
     * @see testSerializeSucceeds
     */
    public static function provideSerializeData(): iterable
    {
        yield 'User entity with encrypted fields masked' => [
            'inputData' => [
                'id' => '123',
                'username' => 'john_doe',
                'creditCard' => '1234-5678-9012-3456',
                'ssn' => '123-45-6789',
                'email' => 'john@example.com',
            ],
            'expectedMaskedData' => [
                'id' => '123',
                'username' => 'john_doe',
                'creditCard' => '*ENCRYPTED*',
                'ssn' => '*ENCRYPTED*',
                'email' => 'john@example.com',
            ],
        ];

        yield 'User entity without encrypted fields in data' => [
            'inputData' => [
                'username' => 'jane_doe',
                'email' => 'jane@example.com',
            ],
            'expectedMaskedData' => [
                'username' => 'jane_doe',
                'email' => 'jane@example.com',
            ],
        ];

        yield 'User entity with only encrypted field present' => [
            'inputData' => [
                'creditCard' => '9999-8888-7777-6666',
            ],
            'expectedMaskedData' => [
                'creditCard' => '*ENCRYPTED*',
            ],
        ];
    }

    public function testSerializeMasksOnlyEncryptableFieldsOfEachSubject(): void
    {
        $sut = new EncryptableFieldMaskingSerializer($this->createDecoratedSerializer(), [
            Author::class => [
                'type' => 'Author',
            ],
            User::class => [
                'type' => 'User',
            ],
        ]);
        $data = [
            'creditCard' => '1234-5678-9012-3456',
            'password' => 'some-password',
        ];

        $authorResult = $sut->serialize($data, new ActivityLogEntity('some-author-id', 'Author', []));
        $userResult = $sut->serialize($data, new ActivityLogEntity('some-user-id', 'User', []));

        self::assertSame('{"creditCard":"1234-5678-9012-3456","password":"some-password"}', $authorResult);
        self::assertSame('{"creditCard":"*ENCRYPTED*","password":"*ENCRYPTED*"}', $userResult);
    }

    public function testSerializePassesContextToDecoratedSerializer(): void
    {
        $sut = new EncryptableFieldMaskingSerializer($this->createDecoratedSerializer(), []);

        $result = $sut->serialize(
            ['createdAt' => new CarbonImmutable('2025-01-02 03:04:05 UTC')],
            new ActivityLogEntity('some-subject-id', 'some-subject-type', []),
            [DateTimeNormalizer::FORMAT_KEY => 'd.m.Y']
        );

        self::assertSame('{"createdAt":"02.01.2025"}', $result);
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/subject_class_not_found
     */
    public function testSerializeSkipsMaskingWhenConfiguredSubjectClassDoesNotExist(): void
    {
        self::bootKernel(['environment' => 'subject_class_not_found']);
        $sut = self::getService(ActivitySubjectDataSerializerInterface::class);
        $subject = new ActivityLogEntity(
            id: '999',
            subjectType: 'removed_user',
            allowedProperties: []
        );

        $result = $sut->serialize(['creditCard' => '9999-8888-7777-6666'], $subject);

        self::assertSame('{"creditCard":"9999-8888-7777-6666"}', $result);
    }

    public function testSerializeSkipsMaskingWhenSubjectTypeIsNotAClass(): void
    {
        $decoratedSerializer = $this->createDecoratedSerializer();
        $subjects = [];
        $serializer = new EncryptableFieldMaskingSerializer($decoratedSerializer, $subjects);
        $subject = new ActivityLogEntity(
            id: '999',
            subjectType: 'custom_user_type',
            allowedProperties: []
        );
        $inputData = [
            'username' => 'bob',
            'creditCard' => '9999-8888-7777-6666',
        ];

        $result = $serializer->serialize($inputData, $subject, []);

        self::assertSame('{"username":"bob","creditCard":"9999-8888-7777-6666"}', $result);
    }

    #[DataProvider('provideSerializeData')]
    public function testSerializeSucceeds(array $inputData, array $expectedMaskedData): void
    {
        $decoratedSerializer = $this->createDecoratedSerializer();
        $subjects = [
            User::class => [
                'type' => 'User',
            ],
        ];
        $serializer = new EncryptableFieldMaskingSerializer($decoratedSerializer, $subjects);
        $subject = new ActivityLogEntity(
            id: 'some-id',
            subjectType: 'User',
            allowedProperties: []
        );

        $result = $serializer->serialize($inputData, $subject, []);

        self::assertNotNull($result);
        $decodedResult = \json_decode($result, true);
        self::assertIsArray($decodedResult);
        self::assertSame($expectedMaskedData, $decodedResult);
    }

    public function testSerializeSucceedsWhenSubjectNotInConfigButIsValidClass(): void
    {
        $decoratedSerializer = $this->createDecoratedSerializer();
        $subjects = [];
        $serializer = new EncryptableFieldMaskingSerializer($decoratedSerializer, $subjects);
        $subject = new ActivityLogEntity(
            id: '789',
            subjectType: User::class,
            allowedProperties: []
        );
        $inputData = [
            'username' => 'alice',
            'creditCard' => '1111-2222-3333-4444',
            'ssn' => '111-22-3333',
        ];

        $result = $serializer->serialize($inputData, $subject, []);

        self::assertSame('{"username":"alice","creditCard":"*ENCRYPTED*","ssn":"*ENCRYPTED*"}', $result);
    }

    private function createDecoratedSerializer(): SymfonyActivitySubjectDataSerializer
    {
        /** @var \EonX\EasyActivity\Common\CircularReferenceHandler\CircularReferenceHandlerInterface $circularReferenceHandler */
        $circularReferenceHandler = self::getService(ConfigServiceId::CircularReferenceHandler->value);

        return new SymfonyActivitySubjectDataSerializer(
            serializer: self::getService(SerializerInterface::class),
            circularReferenceHandler: $circularReferenceHandler,
            disallowedProperties: [],
            fullySerializableProperties: []
        );
    }
}
