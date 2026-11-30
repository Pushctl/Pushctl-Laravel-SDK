<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Facades;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Facade;
use Pushctl\PushctlLaravel\Messages\ApnsChannelStoragePolicy;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\ApnsTargetType;
use Pushctl\PushctlLaravel\Messages\FcmTarget;
use Pushctl\PushctlLaravel\Messages\LiveActivity;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\NowPlayingSession;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @method static Response send(PushctlMessage $message, string|array<mixed> $recipients)
 * @method static Response sendFcm(FcmTarget $target, array<string, mixed> $message, bool $validateOnly = false, ?NotificationPlatform $fcmPlatform = null)
 * @method static Response listFcmTopicSubscriptions(string $installationId, ?int $pageSize = null, ?string $pageToken = null)
 * @method static Response getFcmTopicSubscription(string $installationId, string $topic)
 * @method static Response subscribeToFcmTopic(string $installationId, string $topic)
 * @method static Response updateFcmTopicSubscription(string $installationId, string $topic, ?bool $allowMissing = null)
 * @method static Response unsubscribeFromFcmTopic(string $installationId, string $topic, ?bool $allowMissing = null)
 * @method static Response sendApns(ApnsTarget $target, array<string, mixed> $payload, array<string, string|int> $headers = [])
 * @method static Response registerApnsTarget(string $targetId, ApnsTargetType $type, string $identifier, ?string $walletPassTopic = null)
 * @method static Response listApnsTargets(int $page = 1)
 * @method static Response listInstallationApnsTargets(string $installationId, int $page = 1)
 * @method static Response deleteApnsTarget(string $targetId)
 * @method static Response sendLiveActivity(ApnsTarget $target, LiveActivity $activity, array<string, string|int> $headers = [])
 * @method static Response sendNowPlaying(ApnsTarget $target, NowPlayingSession $session, array<string, string|int> $headers = [])
 * @method static Response sendWalletPass(string $registeredTargetId, array<string, string|int> $headers = [])
 * @method static Response createApnsChannel(ApnsChannelStoragePolicy $storagePolicy, ?string $requestId = null)
 * @method static Response listApnsChannels(?string $requestId = null)
 * @method static Response getApnsChannel(string $channelId, ?string $requestId = null)
 * @method static Response deleteApnsChannel(string $channelId, ?string $requestId = null)
 *
 * @see \Pushctl\PushctlLaravel\Pushctl
 */
class Pushctl extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Pushctl\PushctlLaravel\Pushctl::class;
    }
}
