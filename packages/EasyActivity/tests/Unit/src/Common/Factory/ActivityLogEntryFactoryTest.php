<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Common\Factory;

use Carbon\Carbon;
use EonX\EasyActivity\Common\Entity\ActivityLogEntry;
use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Factory\ActivityLogEntryFactoryInterface;
use EonX\EasyActivity\Common\Resolver\DefaultActorResolver;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Author;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Comment;
use EonX\EasyActivity\Tests\Fixture\App\ValueObject\AuthorExtra;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Uid\NilUuid;

final class ActivityLogEntryFactoryTest extends AbstractUnitTestCase
{
    public function testCreateReturnsNullWhenNoSubjectConfigured(): void
    {
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);

        $result = $sut->create(ActivityAction::Update, new Article(), ['key' => 'value']);

        self::assertNull($result);
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/default_subject_config
     */
    public function testCreateSucceeds(): void
    {
        self::bootKernel(['environment' => 'default_subject_config']);
        $now = Carbon::now();
        Carbon::setTestNow($now);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);

        $result = $sut->create(
            ActivityAction::Create,
            new Article()
                ->setId((string) (new NilUuid())),
            ['title' => [null, 'New Title']]
        );

        self::assertNotNull($result);
        self::assertInstanceOf(ActivityLogEntry::class, $result);
        self::assertNull($result->getActorId());
        self::assertSame(
            '{"title":"New Title"}',
            $result->getSubjectData()
        );
        self::assertNull($result->getSubjectOldData());
        self::assertSame(DefaultActorResolver::DEFAULT_ACTOR_TYPE, $result->getActorType());
        self::assertSame(ActivityAction::Create->value, $result->getAction());
        self::assertNull($result->getActorName());
        self::assertSame((string) (new NilUuid()), $result->getSubjectId());
        self::assertSame(Article::class, $result->getSubjectType());
        self::assertEquals($now, $result->getCreatedAt());
        self::assertEquals($now, $result->getUpdatedAt());
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/custom_actor_resolver
     */
    public function testCreateSucceedsWithActorResolvedFromObject(): void
    {
        self::bootKernel(['environment' => 'custom_actor_resolver']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $author = new Author();
        $author->setId('some-author-id');
        $author->setName('John');

        $result = $sut->create(ActivityAction::Update, $author, ['position' => [1, 2]]);

        self::assertNotNull($result);
        self::assertSame('John', $result->getActorName());
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/only_allowed_actions
     */
    public function testCreateSucceedsWithAllowedActions(): void
    {
        self::bootKernel(['environment' => 'only_allowed_actions']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $article = new Article();
        $article->setId('00000000-0000-0000-0000-000000000001');
        $article->setTitle('Some title');
        $createActionResult = $sut->create(
            ActivityAction::Create,
            $article,
            [
                'title' => [null, $article->getTitle()],
            ]
        );
        $updateActionResult = $sut->create(
            ActivityAction::Update,
            $article,
            [
                'title' => [null, 'some other title'],
            ]
        );

        self::assertNull($createActionResult);
        self::assertNotNull($updateActionResult);
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/allowed_properties_of_related_object
     */
    public function testCreateSucceedsWithAllowedPropertiesOfRelatedObject(): void
    {
        self::bootKernel(['environment' => 'allowed_properties_of_related_object']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $author = new Author();
        $author->setId('some-author-id');
        $author->setName('John');
        $author->setPosition(1);

        $result = $sut->create(
            ActivityAction::Create,
            new Article()
                ->setId('some-article-id'),
            [
                'author' => [null, $author],
                'content' => [null, 'Content'],
                'title' => [null, 'Title'],
            ]
        );

        self::assertNotNull($result);
        self::assertSame('{"author":{"id":"some-author-id","name":"John"},"title":"Title"}', $result->getSubjectData());
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/default_subject_config
     */
    public function testCreateSucceedsWithCollections(): void
    {
        self::bootKernel(['environment' => 'default_subject_config']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $comment1 = new Comment()
            ->setId((string) (new NilUuid()))
            ->setMessage('Test 1');
        $comment2 = new Comment()
            ->setId('00000000-0000-0000-0000-000000000001')
            ->setMessage('Test 2');
        $article = new Article()
            ->setId('00000000-0000-0000-0000-000000000002')
            ->setTitle('Related objects')
            ->setContent('Content')
            ->addComment($comment1)
            ->addComment($comment2);

        $result = $sut->create(
            ActivityAction::Create,
            $article,
            [
                'content' => [null, $article->getContent()],
                'comments' => [null, $article->getComments()],
            ]
        );

        self::assertNotNull($result);
        self::assertEquals(
            [
                'content' => 'Content',
                'comments' => [
                    ['id' => (string) (new NilUuid())],
                    ['id' => '00000000-0000-0000-0000-000000000001'],
                ],
            ],
            \json_decode((string) $result->getSubjectData(), true)
        );
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/custom_activity_subject_data_resolver
     */
    public function testCreateSucceedsWithCustomSubjectDataResolver(): void
    {
        self::bootKernel(['environment' => 'custom_activity_subject_data_resolver']);
        $author = new Author();
        $author->setId((string) (new NilUuid()));
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);

        $result = $sut->create(
            ActivityAction::Update,
            $author,
            ['field' => [1, 2]]
        );

        self::assertNotNull($result);
        self::assertSame('a:1:{s:5:"field";i:1;}', $result->getSubjectData());
        self::assertSame('a:1:{s:5:"field";i:2;}', $result->getSubjectOldData());
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/fully_serializable_properties
     */
    public function testCreateSucceedsWithFullySerializableProperties(): void
    {
        self::bootKernel(['environment' => 'fully_serializable_properties']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);

        $result = $sut->create(
            ActivityAction::Create,
            new Article()
                ->setId('some-article-id'),
            [
                'authorExtra' => [null, new AuthorExtra()->setPhone('111')],
                'editorExtra' => [null, new AuthorExtra()->setPhone('222')],
                'reviewerExtra' => [null, new AuthorExtra()->setPhone('333')],
            ]
        );

        self::assertNotNull($result);
        self::assertSame(
            '{"authorExtra":{"phone":"111"},"editorExtra":{"phone":"222"},"reviewerExtra":[]}',
            $result->getSubjectData()
        );
    }

    public function testCreateSucceedsWithObjectThatImplementsSubjectInterface(): void
    {
        $subjectId = 'subject-id';
        $subjectType = 'subject-type';
        $activityLogEntity = new ActivityLogEntity($subjectId, $subjectType, ['field1']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);

        $result = $sut->create(
            ActivityAction::Update,
            $activityLogEntity,
            [
                'field1' => [1, 2],
                'field2' => [2, 3],
            ]
        );

        self::assertNotNull($result);
        self::assertSame($subjectId, $result->getSubjectId());
        self::assertSame($subjectType, $result->getSubjectType());
        self::assertSame('{"field1":2}', $result->getSubjectData());
        self::assertSame('{"field1":1}', $result->getSubjectOldData());
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/default_subject_config
     */
    public function testCreateSucceedsWithRelatedObjects(): void
    {
        self::bootKernel(['environment' => 'default_subject_config']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $author = new Author();
        $author->setId((string) (new NilUuid()));
        $author->setName('John');
        $author->setPosition(1);
        $article = new Article();
        $article->setId('00000000-0000-0000-0000-000000000001');
        $article->setTitle('Related objects');
        $article->setAuthor($author);

        $result = $sut->create(
            ActivityAction::Create,
            $article,
            [
                'title' => [null, $article->getTitle()],
                'author' => [null, $article->getAuthor()],
            ]
        );

        self::assertNotNull($result);
        self::assertEquals(
            [
                'title' => 'Related objects',
                'author' => ['id' => (string) (new NilUuid())],
            ],
            \json_decode((string) $result->getSubjectData(), true)
        );
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/nested_object_allowed_properties
     */
    public function testCreateSucceedsWithRelatedObjectsWhenConfiguredNestedObjectAllowedProperties(): void
    {
        self::bootKernel(['environment' => 'nested_object_allowed_properties']);
        $sut = self::getService(ActivityLogEntryFactoryInterface::class);
        $author = new Author();
        $author->setId((string) (new NilUuid()));
        $author->setName('John');
        $author->setPosition(1);
        $article = new Article();
        $article->setId('00000000-0000-0000-0000-000000000001');
        $article->setTitle('Related objects');
        $article->setAuthor($author);

        $result = $sut->create(
            ActivityAction::Create,
            $article,
            [
                'title' => [null, 'Related objects'],
                'author' => [null, $article->getAuthor()],
            ]
        );

        self::assertNotNull($result);
        self::assertEquals(
            [
                'title' => 'Related objects',
                'author' => [
                    'name' => 'John',
                    'position' => 1,
                ],
            ],
            \json_decode((string) $result->getSubjectData(), true)
        );
    }
}
