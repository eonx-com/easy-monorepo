<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Encryptable\Listener;

use EonX\EasyEncryption\Encryptable\Encryptor\StringEncryptorInterface;
use EonX\EasyEncryption\Tests\Fixture\App\Entity\Customer;
use EonX\EasyEncryption\Tests\Fixture\App\Entity\Tag;
use EonX\EasyEncryption\Tests\Fixture\App\Listener\CustomerEmailListener;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;

final class DoctrineEncryptionListenerTest extends AbstractSymfonyTestCase
{
    private const string FIRST_EMAIL_HASH = '7226d27075abcb5a878889cd1265cec293f4d4de0dd5117578c5679c977aeed8'
        . '9cbc33853cfb111cc6c0d7a555a607d9653758a2213ff4a9a56e27e17b55f811';

    private const string SECOND_EMAIL_HASH = '5ced2df9cb1b8a4eb761c6116855619f4e4e07ab3f881aec31c784e672b7518a'
        . '9581bd518b68c3a0580cdc32f8dfce00f10a4df7494f4d321f0590cb489afc12';

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
        self::initDatabase();
    }

    public function testInsertSucceeds(): void
    {
        $customer = new Customer()
            ->setId('some-id')
            ->setEmail('First@Example.com');
        $entityManager = self::getEntityManager();
        $entityManager->persist($customer);

        $entityManager->flush();

        $row = $this->fetchCustomer();
        self::assertSame('First@Example.com', $customer->getEmail());
        self::assertSame(self::FIRST_EMAIL_HASH, $row['email']);
        self::assertSame('app', $row['encryptionKeyName']);
        self::assertSame('{"email":"First@Example.com"}', $this->decrypt($row['encryptedData']));
    }

    public function testInsertSucceedsAfterNotEncryptableEntity(): void
    {
        $this->createTagAndCustomer();

        self::assertSame(self::FIRST_EMAIL_HASH, $this->fetchCustomer()['email']);
    }

    public function testInsertSucceedsWithListenerThatReadsEntityInPostFlush(): void
    {
        $this->createCustomer();

        self::assertSame(['First@Example.com'], self::getService(CustomerEmailListener::class)->getEmails());
    }

    public function testInsertSucceedsWithNotEncryptableEntity(): void
    {
        $tag = new Tag()
            ->setId('some-id')
            ->setName('some-name');
        $entityManager = self::getEntityManager();
        $entityManager->persist($tag);

        $entityManager->flush();

        self::assertSame(
            'some-name',
            $entityManager->getConnection()
                ->fetchOne('SELECT name FROM Tag WHERE id = ?', [$tag->getId()])
        );
    }

    public function testInsertSucceedsWithNullValue(): void
    {
        $customer = new Customer()
            ->setId('some-id');
        $entityManager = self::getEntityManager();
        $entityManager->persist($customer);

        $entityManager->flush();

        $row = $this->fetchCustomer();
        self::assertNull($customer->getEmail());
        self::assertNull($row['email']);
        self::assertSame('{"email":null}', $this->decrypt($row['encryptedData']));
    }

    public function testLoadSucceeds(): void
    {
        $this->createCustomer();
        $row = $this->fetchCustomer();
        $entityManager = self::getEntityManager();

        /** @var \EonX\EasyEncryption\Tests\Fixture\App\Entity\Customer $customer */
        $customer = $entityManager->find(Customer::class, 'some-id');
        $changeSet = $entityManager->getUnitOfWork()
            ->getEntityChangeSet($customer);
        $entityManager->flush();

        self::assertSame([], $changeSet);
        self::assertSame('some-id', $customer->getId());
        self::assertSame('First@Example.com', $customer->getEmail());
        self::assertSame($row, $this->fetchCustomer());
    }

    public function testUpdateSucceeds(): void
    {
        $this->createCustomer();
        $entityManager = self::getEntityManager();
        $customer = $entityManager->find(Customer::class, 'some-id');

        $customer?->setEmail('Second@Example.com');
        $entityManager->flush();

        $row = $this->fetchCustomer();
        self::assertSame('Second@Example.com', $customer?->getEmail());
        self::assertSame(self::SECOND_EMAIL_HASH, $row['email']);
        self::assertSame('{"email":"Second@Example.com"}', $this->decrypt($row['encryptedData']));
    }

    public function testUpdateSucceedsAfterNotEncryptableEntity(): void
    {
        [$tag, $customer] = $this->createTagAndCustomer();

        $tag->setName('another-name');
        $customer->setEmail('Second@Example.com');
        self::getEntityManager()->flush();

        self::assertSame(self::SECOND_EMAIL_HASH, $this->fetchCustomer()['email']);
    }

    public function testUpdateSucceedsSeveralTimes(): void
    {
        $customer = new Customer()
            ->setId('some-id')
            ->setEmail('First@Example.com');
        $entityManager = self::getEntityManager();
        $entityManager->persist($customer);
        $entityManager->flush();

        $customer->setStatus('active');
        $entityManager->flush();
        $customer->setEmail('Second@Example.com');
        $entityManager->flush();

        $row = $this->fetchCustomer();
        self::assertSame('Second@Example.com', $customer->getEmail());
        self::assertSame('active', $row['status']);
        self::assertSame(self::SECOND_EMAIL_HASH, $row['email']);
        self::assertSame('{"email":"Second@Example.com"}', $this->decrypt($row['encryptedData']));
    }

    public function testUpdateSucceedsWithNotEncryptableEntity(): void
    {
        $entityManager = self::getEntityManager();
        $tag = new Tag()
            ->setId('some-id')
            ->setName('some-name');
        $entityManager->persist($tag);
        $entityManager->flush();
        $entityManager->clear();
        $tag = $entityManager->find(Tag::class, 'some-id');

        $tag?->setName('another-name');
        $entityManager->flush();

        self::assertSame(
            ['another-name'],
            $entityManager->getConnection()
                ->fetchFirstColumn('SELECT name FROM Tag')
        );
    }

    private function createCustomer(): void
    {
        $customer = new Customer()
            ->setId('some-id')
            ->setEmail('First@Example.com');
        $entityManager = self::getEntityManager();
        $entityManager->persist($customer);
        $entityManager->flush();
        $entityManager->clear();
    }

    /**
     * @return array{0: \EonX\EasyEncryption\Tests\Fixture\App\Entity\Tag, 1: \EonX\EasyEncryption\Tests\Fixture\App\Entity\Customer}
     */
    private function createTagAndCustomer(): array
    {
        $tag = new Tag()
            ->setId('some-id')
            ->setName('some-name');
        $customer = new Customer()
            ->setId('some-id')
            ->setEmail('First@Example.com');
        $entityManager = self::getEntityManager();
        $entityManager->persist($tag);
        $entityManager->persist($customer);
        $entityManager->flush();

        return [$tag, $customer];
    }

    private function decrypt(string $encryptedData): string
    {
        return self::getService(StringEncryptorInterface::class)->decrypt($encryptedData);
    }

    /**
     * @return array{email: string|null, encryptedData: string, encryptionKeyName: string, id: string, status: string}
     */
    private function fetchCustomer(): array
    {
        /** @var array{email: string|null, encryptedData: string, encryptionKeyName: string, id: string, status: string} $row */
        $row = self::getEntityManager()->getConnection()
            ->fetchAssociative('SELECT * FROM Customer WHERE id = ?', ['some-id']);

        return $row;
    }
}
