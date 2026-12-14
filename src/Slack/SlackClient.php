<?php

namespace App\Slack;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client minimal de l'API Web Slack (bot token) : publication d'un message et lien permanent.
 * Désactivé tant que SLACK_BOT_TOKEN ou SLACK_CHANNEL est vide.
 */
class SlackClient
{
    public function __construct(
        #[Autowire(service: 'slack.client')]
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(SLACK_BOT_TOKEN)%')]
        private readonly string $botToken,
        #[Autowire('%env(SLACK_CHANNEL)%')]
        private readonly string $channel,
    ) {
    }

    public function isEnabled(): bool
    {
        return '' !== $this->botToken && '' !== $this->channel;
    }

    /**
     * @return array{channel: string, ts: string}
     */
    public function postMessage(string $text, ?string $channel = null, ?string $threadTs = null): array
    {
        $payload = ['channel' => $channel ?? $this->channel, 'text' => $text, 'unfurl_links' => false];
        if (null !== $threadTs) {
            $payload['thread_ts'] = $threadTs;
        }

        $data = $this->call('POST', 'chat.postMessage', ['json' => $payload]);

        return ['channel' => (string) $data['channel'], 'ts' => (string) $data['ts']];
    }

    public function getPermalink(string $channel, string $ts): string
    {
        return (string) $this->call('GET', 'chat.getPermalink', ['query' => ['channel' => $channel, 'message_ts' => $ts]])['permalink'];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function call(string $method, string $endpoint, array $options): array
    {
        $options['auth_bearer'] = $this->botToken;
        $data = $this->httpClient->request($method, $endpoint, $options)->toArray(false);

        if (true !== ($data['ok'] ?? false)) {
            throw new \RuntimeException(sprintf('Slack %s : %s', $endpoint, $data['error'] ?? 'réponse invalide'));
        }

        return $data;
    }
}
