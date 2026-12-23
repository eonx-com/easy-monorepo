<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Middleware;

use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\PDO\SQLite\Driver;
use EonX\EasyDoctrine\AwsRds\Middleware\AwsRdsMiddleware;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Product;
use EonX\EasyDoctrine\Tests\Fixture\App\Provider\DummyAwsRdsAuthTokenProvider;
use EonX\EasyDoctrine\Tests\Fixture\App\ValueObject\Price;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class MiddlewareTest extends AbstractUnitTestCase
{
    public function testItSucceeds(): void
    {
        $_SERVER['EASY_DOCTRINE_AWS_RDS_IAM_ENABLED'] = 'enabled';
        $_SERVER['EASY_DOCTRINE_AWS_RDS_SSL_ENABLED'] = 'enabled';
        self::bootKernel(['environment' => 'aws_rds_enable']);
        self::initDatabase();
        $entityManager = self::getEntityManager();
        $product = new Product();
        $product->setName('Keyboard');
        $product->setPrice(new Price('1000', 'USD'));
        $entityManager->persist($product);
        $entityManager->flush();

        // @phpstan-ignore-next-line Make fake assert to mark test as used assertion
        self::assertTrue(true);
    }

    public function testWrapResolvesConnectionParams(): void
    {
        $driver = new class (new Driver()) extends AbstractDriverMiddleware {
            private array $params = [];

            public function connect(array $params): DriverConnection
            {
                $this->params = $params;

                return parent::connect($params);
            }

            public function getParams(): array
            {
                return $this->params;
            }
        };
        $middleware = new AwsRdsMiddleware(
            new AwsRdsConnectionParamsResolver(new DummyAwsRdsAuthTokenProvider(), awsUsername: 'some-aws-username')
        );

        $middleware->wrap($driver)
            ->connect([
                'driver' => 'pdo_sqlite',
                'memory' => true,
                'user' => 'some-user',
            ]);

        self::assertSame(
            [
                'driver' => 'pdo_sqlite',
                'memory' => true,
                'user' => 'some-aws-username',
                'password' => 'dummy-auth-token',
            ],
            $driver->getParams()
        );
    }
}
