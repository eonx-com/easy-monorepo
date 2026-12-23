<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Faker\Provider;

use EonX\EasyTest\Faker\Provider\AbnProvider;
use EonX\EasyUtils\Common\Constraint\Abn;
use Faker\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class AbnProviderTest extends TestCase
{
    public function testAbnReturnsValidNumbers(): void
    {
        $faker = Factory::create();
        $faker->addProvider(new AbnProvider($faker));
        $validator = Validation::createValidator();

        for ($i = 0; $i < 100; $i++) {
            $abn = $faker->format('abn');

            self::assertMatchesRegularExpression('/^\d{11}$/', $abn);
            self::assertCount(0, $validator->validate($abn, new Abn()), $abn);
        }
    }
}
