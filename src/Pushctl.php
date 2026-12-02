<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel;

use Composer\InstalledVersions;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use LogicException;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Support\Recipients;
use Stringable;

final readonly class Pushctl
{
    public function __construct(
        private Factory $http,
        private string $url,
        private string $token,
        private int $timeout = 10,
    ) {}

    /**
     * Send a tracked notification to one or more external user IDs.
     *
     * @param  string|int|Stringable|iterable<string|int|Stringable>  $recipients
     */
    public function send(PushctlMessage $message, string|int|Stringable|iterable $recipients): Response
    {
        return $this->request($message->getIdempotencyKey())
            ->post('/api/v1/notifications', [
                'recipients' => ['user_ids' => $this->userIds($recipients)],
                ...$message->toArray(),
            ])
            ->throw();
    }

    /**
     * List an installation's Firebase topic subscriptions.
     */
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

    /**
     * Update a subscription. Pass `allowMissing: true` to create it when it does not exist.
     */
    public function updateFcmTopicSubscription(string $installationId, string $topic, ?bool $allowMissing = null): Response
    {
        return $this->request()->patch($this->fcmTopicSubscriptionsPath($installationId), [
            'topic' => $topic,
            ...($allowMissing === null ? [] : ['allow_missing' => $allowMissing]),
        ])->throw();
    }

    /**
     * Remove a subscription. Pass `allowMissing: true` to succeed when it does not exist.
     */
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

        return $this->http
            ->baseUrl(rtrim($this->url, '/'))
            ->acceptJson()
            ->asJson()
            ->withToken($this->token)
            ->withUserAgent('pushctl-laravel/'.(InstalledVersions::getVersion('pushctl/pushctl-laravel') ?? 'dev'))
            ->timeout($this->timeout)
            ->when($idempotencyKey !== null, static fn (PendingRequest $request): PendingRequest => $request->withHeader('Idempotency-Key', (string) $idempotencyKey));
    }

    /**
     * @param  string|int|Stringable|iterable<string|int|Stringable>  $recipients
     * @return non-empty-list<string>
     */
    private function userIds(string|int|Stringable|iterable $recipients): array
    {
        $userIds = Recipients::from($recipients);

        if ($userIds === []) {
            throw new InvalidArgumentException('At least one Pushctl recipient is required.');
        }

        return $userIds;
    }
}
