<?php
declare(strict_types=1);

use EonX\EasyWebhook\Common\Exception\InvalidSsrfProtectionConfigException;
use EonX\EasyWebhook\Common\Factory\HttpClientFactory;
use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('async')
                ->info('Configures asynchronous sending of webhooks through Symfony Messenger.')
                ->canBeDisabled('Set to false to send webhooks synchronously, with synchronous retries.')
                ->children()
                    ->stringNode('bus')
                        ->info('Messenger bus that gets the webhook retry middleware. '
                            . 'Webhooks are dispatched on the default bus.')
                        ->defaultValue('messenger.bus.default')
                    ->end()
                ->end()
            ->end()
            ->stringNode('method')
                ->info('HTTP method for webhooks that do not set one. When null, POST applies.')
                ->defaultNull()
            ->end()
            ->arrayNode('event')
                ->info('Configures the header that carries the webhook event name.')
                ->canBeDisabled('Set to false to stop adding the event name header to webhook requests.')
                ->children()
                    ->stringNode('header')
                        ->info('Name of the header that carries the webhook event name.')
                        ->defaultValue('X-Webhook-Event')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('id')
                ->info('Configures the header that carries the webhook ID.')
                ->canBeDisabled('Set to false to stop adding the webhook ID header to webhook requests.')
                ->children()
                    ->stringNode('header')
                        ->info('Name of the header that carries the webhook ID.')
                        ->defaultValue('X-Webhook-Id')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('signature')
                ->info('Configures the signature header of webhook requests.')
                ->canBeEnabled('Set to true to sign the webhook body and add the signature header.')
                ->children()
                    ->stringNode('header')
                        ->info('Name of the signature header. When null, X-Webhook-Signature applies.')
                        ->defaultNull()
                    ->end()
                    ->stringNode('signer')
                        ->info('Service ID of the signer. The service must implement WebhookSignerInterface.')
                        ->defaultValue(Rs256WebhookSigner::class)
                    ->end()
                    ->stringNode('secret')
                        ->info('Signing secret for webhooks without their own secret. Signing fails without a secret.')
                        ->defaultNull()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('ssrf_protection')
                ->info('Configures SSRF protection for webhook requests.')
                ->canBeDisabled('Set to false to allow webhook requests to private and reserved IP ranges.')
                ->validate()
                    ->always(static function (array $v): array {
                        // Disabled means allowed_ranges is inert, so don't fail the build on it
                        if ($v['enabled'] === false) {
                            return $v;
                        }

                        // Fail at container build on an allowed_ranges entry that would do nothing
                        try {
                            if (\is_array($v['extra_blocked_ranges']) && \is_array($v['allowed_ranges'])) {
                                HttpClientFactory::validateAllowedRanges(
                                    $v['extra_blocked_ranges'],
                                    $v['allowed_ranges']
                                );
                            }

                            if (\is_array($v['allowed_hosts'])) {
                                HttpClientFactory::validateAllowedHosts(
                                    HttpClientFactory::normalizeAllowedHosts($v['allowed_hosts'])
                                );
                            }
                        } catch (InvalidSsrfProtectionConfigException $exception) {
                            throw new InvalidConfigurationException(
                                message: $exception->getMessage(),
                                code: $exception->getCode(),
                                previous: $exception
                            );
                        }

                        return $v;
                    })
                ->end()
                ->children()
                    ->arrayNode('extra_blocked_ranges')
                        ->info(
                            'Additional CIDR ranges to reject as SSRF targets, on top of the standard '
                            . 'private + reserved defaults (which include the link-local 169.254.0.0/16 '
                            . 'used by cloud metadata endpoints). Checked against the resolved IP of every '
                            . 'request and redirect hop.'
                        )
                        ->defaultValue([])
                        ->stringPrototype()->end()
                    ->end()
                    ->arrayNode('allowed_ranges')
                        ->info(
                            'CIDR ranges to unblock by REMOVING a matching entry from the default block '
                            . 'list (e.g. "127.0.0.0/8" to reach IPv4 localhost). Each entry must match a '
                            . 'default range verbatim and must not be covered by another default (e.g. '
                            . '"::1/128" is inside "::/96"), otherwise it is rejected at startup. To reach '
                            . 'hosts this cannot express, use "enabled: false".'
                        )
                        ->defaultValue([])
                        ->stringPrototype()->end()
                    ->end()
                    ->variableNode('allowed_hosts')
                        ->info(
                            'Hostnames whose requests bypass the SSRF check entirely, for a legitimate '
                            . 'private target such as an internal load balancer published in public DNS '
                            . 'with private addresses. An entry is "host", which matches the default port of '
                            . 'the URL scheme only (443 for https, 80 for http), or "host:port" for any other '
                            . 'port. Matching is case-insensitive; no scheme, path or wildcard, and an IP '
                            . 'literal in a URL never matches. Redirects from an allowed host are never '
                            . 'followed. All other hosts stay fully protected. Accepts an env placeholder '
                            . 'such as env(csv:VAR); an empty variable means an empty list.'
                        )
                        ->defaultValue([])
                        ->validate()
                            ->always(static function (mixed $v): array {
                                if (\is_array($v) === false || \array_filter($v, \is_string(...)) !== $v) {
                                    throw new InvalidConfigurationException(
                                        'The "easy_webhook.ssrf_protection.allowed_hosts" option must be a list '
                                        . 'of hostnames, or an env placeholder such as env(csv:VAR).'
                                    );
                                }

                                return $v;
                            })
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('request_limits')
                ->canBeDisabled('Set to false to stop these limits. Webhook options and client defaults still apply.')
                ->info('Guards against DoS from a slow or oversized webhook response.')
                ->children()
                    ->integerNode('timeout')
                        ->defaultValue(HttpClientFactory::DEFAULT_TIMEOUT)
                        ->min(0)
                        ->info(
                            'Idle timeout in seconds - abort when the target stalls. '
                            . '0 keeps PHP default_socket_timeout.'
                        )
                    ->end()
                    ->integerNode('max_duration')
                        ->defaultValue(HttpClientFactory::DEFAULT_MAX_DURATION)
                        ->min(0)
                        ->info(
                            'Total request duration cap in seconds - guards against a slow/trickling '
                            . 'target holding a worker open. 0 = unlimited.'
                        )
                    ->end()
                    ->integerNode('max_response_bytes')
                        ->defaultValue(HttpClientFactory::DEFAULT_MAX_RESPONSE_BYTES)
                        ->min(0)
                        ->info(
                            'Maximum response body size in bytes before the transfer is aborted, '
                            . 'guarding against memory/storage exhaustion. 0 = unlimited.'
                        )
                    ->end()
                ->end()
            ->end()
            ->booleanNode('use_default_middleware')
                ->info('When false, the default middleware is not registered, so the body is not formatted.')
                ->defaultTrue()
            ->end()
        ->end();
};
