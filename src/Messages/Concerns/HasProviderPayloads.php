<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use Pushctl\PushctlLaravel\Enums\ApnsPriority;
use Pushctl\PushctlLaravel\Enums\ApnsPushType;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * Native provider fields for a tracked send.
 *
 * @mixin PushctlMessage
 */
trait HasProviderPayloads
{
    /**
     * Set FCM HTTP v1 message fields, such as `android`, `android_v2`, or `apns`.
     *
     * @param  array<string, mixed>  $message
     */
    public function fcm(array $message): static
    {
        return $this->option('fcm', Payload::encode($message, fcmHeaders: true));
    }

    /**
     * Set native APNs request headers and payload overrides.
     *
     * @param  array<string, string|int|ApnsPriority|ApnsPushType>  $headers
     * @param  array<string, mixed>  $payload
     */
    public function apns(array $headers = [], array $payload = []): static
    {
        return $this
            ->option('apns.headers', $headers === [] ? null : Payload::encode($headers))
            ->option('apns.payload', $payload === [] ? null : Payload::encode($payload));
    }
}
