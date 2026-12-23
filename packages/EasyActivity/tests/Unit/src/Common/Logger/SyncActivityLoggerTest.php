<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Common\Logger;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Logger\ActivityLoggerInterface;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLog;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Comment;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;

/**
 * @see packages/EasyActivity/tests/Fixture/app/config/packages/sync_logger
 */
final class SyncActivityLoggerTest extends AbstractUnitTestCase
{
    use MessengerAssertionsTrait;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel(['environment' => 'sync_logger']);
        $this->initDatabase();
    }

    public function testAddActivityLogEntryDoesNotStoreEntryWhenSubjectIsNotConfigured(): void
    {
        $sut = self::getService(ActivityLoggerInterface::class);

        $sut->addActivityLogEntry(
            ActivityAction::Update,
            new Comment()
                ->setId('some-comment-id'),
            ['message' => ['Old message', 'New message']]
        );

        self::assertEntityCount(ActivityLog::class, 0);
    }

    public function testAddActivityLogEntryStoresEntryWithoutSendingMessage(): void
    {
        $sut = self::getService(ActivityLoggerInterface::class);

        $sut->addActivityLogEntry(
            ActivityAction::Update,
            new Article()
                ->setId('some-article-id'),
            ['title' => ['Old title', 'New title']]
        );

        self::assertCountOfMessagesSentToAsyncTransport(0);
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
