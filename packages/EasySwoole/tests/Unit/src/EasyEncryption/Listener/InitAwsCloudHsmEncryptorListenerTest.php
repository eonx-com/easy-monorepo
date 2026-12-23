<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\EasyEncryption\Listener;

use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('openswoole')]
final class InitAwsCloudHsmEncryptorListenerTest extends AbstractUnitTestCase
{
    public function testItIgnoresOtherEncryptor(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasyEncryption\Common\Encryptor\Encryptor;
            use EonX\EasyEncryption\Common\Factory\DefaultEncryptionKeyFactory;
            use EonX\EasyEncryption\Common\Provider\DefaultEncryptionKeyProvider;
            use EonX\EasySwoole\Common\Event\WorkerStartEvent;
            use EonX\EasySwoole\EasyEncryption\Listener\InitAwsCloudHsmEncryptorListener;
            use Swoole\Http\Server;

            $keyFactory = new DefaultEncryptionKeyFactory();
            $encryptor = new Encryptor($keyFactory, new DefaultEncryptionKeyProvider($keyFactory, []));

            (new InitAwsCloudHsmEncryptorListener($encryptor))(new WorkerStartEvent(new Server('127.0.0.1', 0), 0));

            echo 'Finished';
            PHP);

        self::assertSame('Finished', $output);
    }
}
