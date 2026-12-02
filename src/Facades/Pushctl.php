<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Facades;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Facade;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @method static Response send(PushctlMessage $message, string|int|\Stringable|iterable<string|int|\Stringable> $recipients)
 * @method static Response listFcmTopicSubscriptions(string $installationId, ?int $pageSize = null, ?string $pageToken = null)
 * @method static Response getFcmTopicSubscription(string $installationId, string $topic)
 * @method static Response subscribeToFcmTopic(string $installationId, string $topic)
 * @method static Response updateFcmTopicSubscription(string $installationId, string $topic, ?bool $allowMissing = null)
 * @method static Response unsubscribeFromFcmTopic(string $installationId, string $topic, ?bool $allowMissing = null)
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
