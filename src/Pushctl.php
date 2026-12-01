<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use LogicException;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

final readonly class Pushctl
{
    public function __construct(
        private Factory $http,
        private string $url,
        private string $token,
        private int $timeout = 10,
    ) {}

    /**
     * @param  string|array<mixed>  $recipients
     */
    public function send(PushctlMessage $message, string|array $recipients): Response
    {
        $response = $this->request($message->idempotencyKey)
            ->post('/api/v1/notifications', $message->toArray($this->recipients($recipients)));

        return $response->throw();
    }

    public function listFcmTopicSubscriptions(string $installationId, ?int $pageSize = null, ?string $pageToken = null): Response
    {
        return $this->request()->get($this->fcmTopicSubscriptionsPath($installationId), array_filter([
            'page_size' => $pageSize,
            'page_token' => $pageToken,
        ], static fn (int|string|null $value): bool => $value !== null))->throw();
    }

    public function getFcmTopicSubscription(string $installationId, string $topic): Response
    {
        return $this->request()->get($this->fcmTopicSubscriptionsPath($installationId), ['topic' => $topic])->throw();
    }

    public function subscribeToFcmTopic(string $installationId, string $topic): Response
    {
        return $this->request()->post($this->fcmTopicSubscriptionsPath($installationId), ['topic' => $topic])->throw();
    }

    public function updateFcmTopicSubscription(string $installationId, string $topic, ?bool $allowMissing = null): Response
    {
        return $this->request()->patch($this->fcmTopicSubscriptionsPath($installationId), [
            'topic' => $topic,
            ...($allowMissing === null ? [] : ['allow_missing' => $allowMissing]),
        ])->throw();
    }

    public function unsubscribeFromFcmTopic(string $installationId, string $topic, ?bool $allowMissing = null): Response
    {
        return $this->request()->withQueryParameters([
            'topic' => $topic,
            ...($allowMissing === null ? [] : ['allow_missing' => $allowMissing ? 'true' : 'false']),
        ])->delete($this->fcmTopicSubscriptionsPath($installationId))->throw();
    }

    private function fcmTopicSubscriptionsPath(string $installationId): string
    {
        return '/api/v1/provider-notifications/fcm/installations/'.rawurlencode($installationId).'/topic-subscriptions';
    }

    private function request(?string $idempotencyKey = null): PendingRequest
    {
        if ($this->url === '') {
            throw new LogicException('Pushctl is not configured. Set PUSHCTL_URL in your environment.');
        }

        if ($this->token === '') {
            throw new LogicException('Pushctl is not configured. Set PUSHCTL_TOKEN in your environment.');
        }

        $request = $this->http
            ->baseUrl(rtrim($this->url, '/'))
            ->acceptJson()
            ->asJson()
            ->withToken($this->token)
            ->timeout($this->timeout);

        if ($idempotencyKey !== null) {
            $request->withHeader('Idempotency-Key', $idempotencyKey);
        }

        return $request;
    }

    /**
     * @param  string|array<mixed>  $recipients
     * @return non-empty-list<string>
     */
    private function recipients(string|array $recipients): array
    {
        $recipients = is_string($recipients) ? [$recipients] : $recipients;
        $recipients = array_values(array_unique(array_filter(
            $recipients,
            static fn (mixed $recipient): bool => is_string($recipient) && $recipient !== '',
        )));

        if ($recipients === []) {
            throw new InvalidArgumentException('At least one Pushctl recipient is required.');
        }

        return $recipients;
    }
}
