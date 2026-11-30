<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use LogicException;
use Pushctl\PushctlLaravel\Messages\ApnsChannelStoragePolicy;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\ApnsTargetType;
use Pushctl\PushctlLaravel\Messages\FcmTarget;
use Pushctl\PushctlLaravel\Messages\LiveActivity;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\NowPlayingSession;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

final readonly class Pushctl
{
    private const string APNS_CHANNELS_PATH = '/api/v1/provider-notifications/apns/channels';

    private const string APNS_TARGETS_PATH = '/api/v1/provider-notifications/apns/targets';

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

    /** @param array<string, mixed> $message */
    public function sendFcm(FcmTarget $target, array $message, bool $validateOnly = false, ?NotificationPlatform $fcmPlatform = null): Response
    {
        return $this->request()->post('/api/v1/provider-notifications/fcm', [
            'recipients' => $target->toArray(),
            'fcm' => $message,
            ...($validateOnly ? ['validate_only' => true] : []),
            ...($fcmPlatform === null ? [] : ['fcm_platform' => $fcmPlatform->value]),
        ])->throw();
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

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|int>  $headers
     */
    public function sendApns(ApnsTarget $target, array $payload, array $headers = []): Response
    {
        return $this->request()->post('/api/v1/provider-notifications/apns', [
            'recipients' => $target->toArray(),
            'apns' => ['headers' => (object) $headers, 'payload' => (object) $payload],
        ])->throw();
    }

    public function registerApnsTarget(string $targetId, ApnsTargetType $type, string $identifier, ?string $walletPassTopic = null): Response
    {
        return $this->request()->put(self::APNS_TARGETS_PATH.'/'.rawurlencode($targetId), [
            'type' => $type->value,
            'identifier' => $identifier,
            ...($walletPassTopic === null ? [] : ['wallet_pass_topic' => $walletPassTopic]),
        ])->throw();
    }

    public function listApnsTargets(int $page = 1): Response
    {
        return $this->request()->get(self::APNS_TARGETS_PATH, ['page' => $page])->throw();
    }

    public function listInstallationApnsTargets(string $installationId, int $page = 1): Response
    {
        return $this->request()->get('/api/v1/installations/'.rawurlencode($installationId).'/push-targets', ['page' => $page])->throw();
    }

    public function deleteApnsTarget(string $targetId): Response
    {
        return $this->request()->delete(self::APNS_TARGETS_PATH.'/'.rawurlencode($targetId))->throw();
    }

    /** @param array<string, string|int> $headers */
    public function sendLiveActivity(ApnsTarget $target, LiveActivity $activity, array $headers = []): Response
    {
        return $this->sendApns($target, $activity->toArray(), ['apns-push-type' => 'liveactivity'] + $headers);
    }

    /** @param array<string, string|int> $headers */
    public function sendNowPlaying(ApnsTarget $target, NowPlayingSession $session, array $headers = []): Response
    {
        return $this->sendApns($target, $session->toArray(), ['apns-push-type' => 'nowplaying'] + $headers);
    }

    /** @param array<string, string|int> $headers */
    public function sendWalletPass(string $registeredTargetId, array $headers = []): Response
    {
        return $this->sendApns(ApnsTarget::registered($registeredTargetId), [], $headers);
    }

    public function createApnsChannel(ApnsChannelStoragePolicy $storagePolicy, ?string $requestId = null): Response
    {
        return $this->request()->post(self::APNS_CHANNELS_PATH, [
            'storage_policy' => $storagePolicy->value,
            ...($requestId === null ? [] : ['request_id' => $requestId]),
        ])->throw();
    }

    public function listApnsChannels(?string $requestId = null): Response
    {
        return $this->request()->get(self::APNS_CHANNELS_PATH, $this->channelQuery(null, $requestId))->throw();
    }

    public function getApnsChannel(string $channelId, ?string $requestId = null): Response
    {
        return $this->request()->get(self::APNS_CHANNELS_PATH, $this->channelQuery($channelId, $requestId))->throw();
    }

    public function deleteApnsChannel(string $channelId, ?string $requestId = null): Response
    {
        return $this->request()->withQueryParameters($this->channelQuery($channelId, $requestId))
            ->delete(self::APNS_CHANNELS_PATH)
            ->throw();
    }

    /** @return array{channel_id?: string, request_id?: string} */
    private function channelQuery(?string $channelId, ?string $requestId): array
    {
        return array_filter([
            'channel_id' => $channelId,
            'request_id' => $requestId,
        ], static fn (?string $value): bool => $value !== null);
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
