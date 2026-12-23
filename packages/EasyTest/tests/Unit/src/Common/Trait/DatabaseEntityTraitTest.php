<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use DateTimeImmutable;
use EonX\EasyTest\Common\Trait\DatabaseEntityTrait;
use EonX\EasyTest\Tests\Fixture\App\Entity\Article;
use EonX\EasyTest\Tests\Fixture\App\Entity\Author;
use EonX\EasyTest\Tests\Fixture\App\Entity\Price;
use EonX\EasyTest\Tests\Unit\AbstractSymfonyTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

final class DatabaseEntityTraitTest extends AbstractSymfonyTestCase
{
    use DatabaseEntityTrait;

    private const string AUTHOR_ID = '0193f5a0-0000-7000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
    }

    /**
     * @see testFindOneEntityReturnsTheMatchingEntity
     */
    public static function provideMatchingCriteria(): iterable
    {
        yield 'no criteria' => [
            'criteria' => [],
        ];

        yield 'string' => [
            'criteria' => ['title' => 'some-title'],
        ];

        yield 'null' => [
            'criteria' => ['summary' => null],
        ];

        yield 'embedded property' => [
            'criteria' => ['price.amount' => 100],
        ];

        yield 'several properties' => [
            'criteria' => [
                'price.amount' => 100,
                'price.currency' => 'AUD',
                'summary' => null,
                'title' => 'some-title',
            ],
        ];

        yield 'part of a JSON property' => [
            'criteria' => ['metadata' => ['color' => 'red']],
            'jsonAttributes' => ['metadata'],
        ];
    }

    /**
     * @see testFindOneEntityReturnsNullWhenNothingMatches
     */
    public static function provideNotMatchingCriteria(): iterable
    {
        yield 'string' => [
            'criteria' => ['title' => 'another-title'],
        ];

        yield 'embedded property' => [
            'criteria' => ['price.amount' => 101],
        ];

        yield 'one of several properties' => [
            'criteria' => [
                'price.currency' => 'USD',
                'title' => 'some-title',
            ],
        ];

        yield 'property after a matching null' => [
            'criteria' => [
                'summary' => null,
                'title' => 'another-title',
            ],
        ];

        yield 'property after a matching JSON property' => [
            'criteria' => [
                'metadata' => ['color' => 'red'],
                'title' => 'another-title',
            ],
            'jsonAttributes' => ['metadata'],
        ];

        yield 'null for a property with a value' => [
            'criteria' => ['title' => null],
        ];

        yield 'part of a JSON property' => [
            'criteria' => ['metadata' => ['color' => 'green']],
            'jsonAttributes' => ['metadata'],
        ];
    }

    public function testAssertEntityCountFails(): void
    {
        self::arrangeArticle();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(\sprintf(
            <<<'TEXT'
                Expected 2, but 1 %1$s entities were found in the database.

                Query params:
                [
                  "title" => "some-title"
                ]


                The following %1$s entities were found:

                #Entity 0
                TEXT,
            Article::class
        ));

        self::assertEntityCount(Article::class, 2, ['title' => 'some-title']);
    }

    public function testAssertEntityCountFailsWithoutEntities(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(\sprintf(
            <<<'TEXT'
                Expected 1, but 0 %1$s entities were found in the database.

                Query params:
                none

                No %1$s entities found in the database.
                TEXT,
            Article::class
        ));

        self::assertEntityCount(Article::class, 1);
    }

    public function testAssertEntityCountSucceeds(): void
    {
        self::arrangeArticle();
        self::arrangeArticle(2, 'another-title');

        self::assertEntityCount(Article::class, 2);
        self::assertEntityCount(Article::class, 1, ['title' => 'some-title']);
        self::assertEntityCount(Article::class, 0, ['title' => 'unknown-title']);
    }

    public function testAssertEntityDoesNotExistFails(): void
    {
        self::arrangeArticle();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            \sprintf("Failed asserting that the %s doesn't exist in the database.\n\nQuery params:\n[", Article::class)
        );

        self::assertEntityDoesNotExist(Article::class, ['title' => 'some-title']);
    }

    public function testAssertEntityDoesNotExistFailsWithTheGivenMessageAndAllProperties(): void
    {
        self::arrangeArticle();

        $message = '';

        try {
            self::assertEntityDoesNotExist(Article::class, message: 'Some message');
        } catch (AssertionFailedError $exception) {
            $message = $exception->getMessage();
        }

        self::assertStringStartsWith("Some message\n\nQuery params:\nnone\n", $message);
        self::assertStringContainsString('title: "some-title"', $message);
        self::assertStringContainsString('amount: 100', $message);
        self::assertStringContainsString('name: "some-author"', $message);
        self::assertStringContainsString(\sprintf('uid: "%s"', self::AUTHOR_ID), $message);
        self::assertStringNotContainsString('toBase58', $message);
        self::assertStringContainsString('date: "2035-01-02T03:04:05+00:00"', $message);
    }

    public function testAssertEntityDoesNotExistSucceeds(): void
    {
        self::assertEntityDoesNotExist(Article::class);

        self::arrangeArticle();

        self::assertEntityDoesNotExist(Article::class, ['title' => 'another-title']);
    }

    public function testAssertEntityExistsFailsAndShowsAllPropertiesOfNestedEntities(): void
    {
        self::arrangeArticle();
        $author = self::arrangeArticle(2, 'another-title')->getAuthor();

        $message = '';

        try {
            self::assertEntityExists(Article::class, ['author' => $author, 'title' => 'unknown-title']);
        } catch (AssertionFailedError $exception) {
            $message = $exception->getMessage();
        }

        self::assertMatchesRegularExpression(
            '/#Entity 0\n.+-articles: .+-title: "another-title"\n.+-summary: null\n.+#Entity 1\n/s',
            $message
        );
    }

    public function testAssertEntityExistsFailsAndShowsOnlyTheRequestedProperties(): void
    {
        self::arrangeArticle();

        $message = '';

        try {
            self::assertEntityExists(Article::class, ['title' => 'another-title', 'summary' => null]);
        } catch (AssertionFailedError $exception) {
            $message = $exception->getMessage();
        }

        self::assertStringStartsWith(
            \sprintf('Failed asserting that the %s exists in the database.', Article::class),
            $message
        );
        self::assertStringContainsString("  \"title\" => \"another-title\"\n  \"summary\" => null\n", $message);
        self::assertMatchesRegularExpression('/-summary: null\n\s+-title: "some-title"\n}/', $message);
        self::assertStringNotContainsString('amount', $message);
        self::assertStringNotContainsString('some-author', $message);
    }

    public function testAssertEntityExistsFailsForJsonAttributes(): void
    {
        self::arrangeArticle();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage("Some message\n\nQuery params:\n[");

        self::assertEntityExists(Article::class, ['metadata' => ['color' => 'green']], ['metadata'], 'Some message');
    }

    public function testAssertEntityExistsSucceeds(): void
    {
        self::arrangeArticle();

        self::assertEntityExists(Article::class, ['title' => 'some-title']);
        self::assertEntityExists(Article::class, ['metadata' => ['size' => 'large']], ['metadata']);
    }

    #[DataProvider('provideNotMatchingCriteria')]
    public function testFindOneEntityReturnsNullWhenNothingMatches(array $criteria, ?array $jsonAttributes = null): void
    {
        self::arrangeArticle();

        $entity = self::findOneEntity(Article::class, $criteria, $jsonAttributes);

        self::assertNull($entity);
    }

    public function testFindOneEntityReturnsOneOfSeveralMatchingEntities(): void
    {
        self::arrangeArticle();
        self::arrangeArticle(2);

        $entity = self::findOneEntity(Article::class, ['title' => 'some-title']);

        self::assertInstanceOf(Article::class, $entity);
    }

    #[DataProvider('provideMatchingCriteria')]
    public function testFindOneEntityReturnsTheMatchingEntity(array $criteria, ?array $jsonAttributes = null): void
    {
        $article = self::arrangeArticle();

        $entity = self::findOneEntity(Article::class, $criteria, $jsonAttributes);

        self::assertSame($article, $entity);
    }

    public function testNormalizeEntityKeepsTheSizeOfACollectionWithAnAsterisk(): void
    {
        $author = self::arrangeArticle()->getAuthor();

        $result = self::normalizeEntity($author, ['name', 'articles' => ['*' => ['title']]]);

        self::assertSame('some-author', $result['name']);
        self::assertCount(1, $result['articles']);
    }

    public function testNormalizeEntityReturnsAllAttributes(): void
    {
        $price = new Price(100, 'AUD');

        $result = self::normalizeEntity($price);

        self::assertSame(
            [
                'amount' => 100,
                'currency' => 'AUD',
            ],
            $result
        );
    }

    public function testNormalizeEntityReturnsTheGivenAttributes(): void
    {
        $article = self::arrangeArticle();

        $result = self::normalizeEntity($article, ['author' => ['id'], 'publishedAt', 'price' => ['amount']]);

        self::assertEquals(
            [
                'author' => [
                    'id' => self::AUTHOR_ID,
                ],
                'price' => [
                    'amount' => 100,
                ],
                'publishedAt' => '2035-01-02T03:04:05+00:00',
            ],
            $result
        );
    }

    private static function arrangeArticle(int $id = 1, string $title = 'some-title'): Article
    {
        $entityManager = self::getEntityManager();
        $authorId = Uuid::fromString(self::AUTHOR_ID);
        $author = $entityManager->find(Author::class, $authorId) ?? new Author($authorId, 'some-author');
        $article = new Article(
            $id,
            $author,
            $title,
            new Price(100, 'AUD'),
            new DateTimeImmutable('2035-01-02 03:04:05 UTC'),
            [
                'color' => 'red',
                'size' => 'large',
            ]
        );
        $entityManager->persist($author);
        $entityManager->persist($article);
        $entityManager->flush();

        return $article;
    }
}
