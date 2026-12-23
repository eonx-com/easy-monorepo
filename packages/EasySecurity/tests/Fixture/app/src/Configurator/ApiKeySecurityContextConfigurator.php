<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Configurator;

use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasySecurity\Common\Configurator\AbstractFromApiKeyConfigurator;
use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use EonX\EasySecurity\Tests\Fixture\App\Entity\SymfonyUser;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomeRole;
use EonX\EasySecurity\Tests\Stub\Entity\ProviderStub;
use EonX\EasySecurity\Tests\Stub\Entity\UserStub;
use Symfony\Component\HttpFoundation\Request;

final class ApiKeySecurityContextConfigurator extends AbstractFromApiKeyConfigurator
{
    public const string API_KEY_FULL = 'some-full-api-key';

    public const string API_KEY_NOT_SYMFONY_USER = 'some-not-symfony-user-api-key';

    public const string API_KEY_WITHOUT_USER = 'some-without-user-api-key';

    protected function doConfigure(SecurityContextInterface $context, Request $request, ApiKey $apiKey): void
    {
        if ($apiKey->getApiKey() === self::API_KEY_FULL) {
            $context->setProvider(new ProviderStub('some-provider-id'));
            $context->setRoles(SomeRole::Manager->value);
            $context->setUser(new SymfonyUser('some-symfony-user'));
        }

        if ($apiKey->getApiKey() === self::API_KEY_NOT_SYMFONY_USER) {
            $context->setUser(new UserStub('some-not-symfony-user'));
        }
    }
}
