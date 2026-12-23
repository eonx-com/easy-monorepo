<?php
declare(strict_types=1);

return [
    /**
     * Encryption key associated with default key name.
     */
    'default_encryption_key' => \env('APP_KEY'),

    /**
     * Default key name to use when none provided.
     */
    'default_key_name' => 'app',

    /**
     * Optional salt used with default encryption key if provided/needed.
     */
    'default_salt' => \env('APP_SALT'),

    /**
     * Normalization(s) applied to an encryptable field value before it is hashed.
     */
    'default_hash_normalizations' => ['lowercase'],

    /**
     * Enable key resolve for default encryption key.
     */
    'use_default_key_resolvers' => true,

    'max_chunk_size' => 16224,

    'aws_cloud_hsm_encryptor' => [
        'enabled' => false,

        'ca_cert_file' => '',

        'disable_key_availability_check' => false,

        'ip_address' => '',

        'cluster_id' => '',

        'region' => '',

        'server_client_cert_file' => '',

        'server_client_key_file' => '',

        /**
         * Supported types: hsm1, hsm2m.
         * Used only when use_aws_cloud_hsm_configure_tool is false.
         */
        'cluster_type' => 'hsm1',

        /**
         * Supported ports: 2223, 2225.
         * Used only when use_aws_cloud_hsm_configure_tool is false.
         */
        'server_port' => 2223,

        'sdk_options' => [],

        'role_arn' => '',

        'use_aws_cloud_hsm_configure_tool' => false,

        'user_pin' => '',

        'aad' => '',
    ],
];
