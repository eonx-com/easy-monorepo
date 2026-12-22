<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Common\Logger;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Logger\ActivityLoggerInterface;
use EonX\EasyActivity\Messenger\Message\ActivityLogEntryMessage;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLog;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Comment;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;

/**
 * @see packages/EasyActivity/tests/Fixture/app/config/packages/async_transport
 */
final class AsyncActivityLoggerTest extends AbstractUnitTestCase
{
    use MessengerAssertionsTrait;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel(['environment' => 'async_transport']);
        $this->initDatabase();
    }

    public function testAddActivityLogEntryDoesNotSendMessageWhenSubjectIsNotConfigured(): void
    {
        $sut = self::getService(ActivityLoggerInterface::class);

        $sut->addActivityLogEntry(
            ActivityAction::Update,
            new Comment()
                ->setId('some-comment-id'),
            ['message' => ['Old message', 'New message']]
        );

        self::assertCountOfMessagesSentToAsyncTransport(0);
    }

    public function testAddActivityLogEntrySendsMessageWithoutStoringEntry(): void
    {
        $sut = self::getService(ActivityLoggerInterface::class);

        $sut->addActivityLogEntry(
            ActivityAction::Update,
            new Article()
                ->setId('some-article-id'),
            ['title' => ['Old title', 'New title']]
        );

        self::assertCountOfMessagesSentToAsyncTransport(1, ActivityLogEntryMessage::class);
        self::assertEntityCount(ActivityLog::class, 0);
    }

    public function testEntryIsStoredWhenMessageIsConsumed(): void
    {
        $sut = self::getService(ActivityLoggerInterface::class);

        $sut->addActivityLogEntry(
            ActivityAction::Update,
            new Article()
                ->setId('some-article-id'),
            ['title' => ['Old title', 'New title']]
        );
        self::consumeAsyncMessages();

        self::assertEntityCount(ActivityLog::class, 1);
        self::assertEntityExists(ActivityLog::class, [
            'action' => 'update',
            'actorType' => 'system',
            'subjectData' => '{"title":"New title"}',
            'subjectId' => 'some-article-id',
            'subjectOldData' => '{"title":"Old title"}',
            'subjectType' => Article::class,
        ]);
    }
}
