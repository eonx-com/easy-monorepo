<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_doctrine' => [
        'aws_rds' => [
            'iam' => [
                'assume_role_arn' => 'some-role-arn',
                'assume_role_duration_seconds' => 1200,
                'assume_role_region' => 'us-west-2',
                'assume_role_session_name' => 'some-session-name',
                'auth_token_lifetime_in_minutes' => 5,
                'aws_region' => 'us-east-1',
                'aws_username' => 'some-aws-username',
                'logger' => 'some_iam_logger',
            ],
            'ssl' => [
                'ca_path' => __FILE__,
                'logger' => 'some_ssl_logger',
            ],
        ],
    ],
]);
