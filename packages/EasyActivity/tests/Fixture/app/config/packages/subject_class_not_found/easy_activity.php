<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyActivity\Tests\Unit\EasyEncryption\Serializer\EncryptableFieldMaskingSerializerTest::testSerializeSkipsMaskingWhenConfiguredSubjectClassDoesNotExist
 */
return App::config([
    'easy_activity' => [
        'subjects' => [
            'App\Entity\RemovedUser' => [
                'type' => 'removed_user',
            ],
        ],
    ],
]);
