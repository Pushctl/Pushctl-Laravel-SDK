<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use InvalidArgumentException;
use Pushctl\PushctlLaravel\Enums\IosTransport;
use Pushctl\PushctlLaravel\Enums\NotificationPlatform;
use Pushctl\PushctlLaravel\Enums\NotificationPriority;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @mixin PushctlMessage
 */
trait HasDeliveryOptions
{
    /**
     * Set how long, in seconds, the providers keep trying to deliver the notification.
     */
    public function ttl(int $seconds): static
    {
        if ($seconds < 0 || $seconds > 2_419_200) {
            throw new InvalidArgumentException('Pushctl TTL must be between 0 and 2419200 seconds.');
        }

        return $this->option('ttl', $seconds);
    }

    public function priority(NotificationPriority $priority): static
    {
        return $this->option('priority', $priority);
    }

    /**
     * Deliver the notification immediately, even when the device is idle.
     */
    public function highPriority(): static
    {
        return $this->priority(NotificationPriority::High);
    }

    /**
     * Let a newer notification with the same ID replace an undelivered one.
     */
    public function collapseId(string $collapseId): static
    {
        if (strlen($collapseId) > 64) {
            throw new InvalidArgumentException('Pushctl collapse IDs may not exceed 64 bytes.');
        }

        return $this->option('collapse_id', $collapseId);
    }

    /**
     * Only deliver to installations on the given platforms.
     */
    public function platforms(NotificationPlatform ...$platforms): static
    {
        if ($platforms === []) {
            throw new InvalidArgumentException('At least one Pushctl platform is required.');
        }

        return $this->option('platforms', array_values(array_unique(array_map(
            static fn (NotificationPlatform $platform): string => $platform->value,
            $platforms,
        ))));
    }

    public function onlyAndroid(): static
    {
        return $this->platforms(NotificationPlatform::Android);
    }

    public function onlyIos(): static
    {
        return $this->platforms(NotificationPlatform::Ios);
    }

    /**
     * Deliver data to the app's background handler without showing a notification.
     */
    public function background(bool $background = true): static
    {
        return $this->option('background', $background);
    }

    /**
     * Choose how Pushctl reaches iOS installations. APNs is the default.
     */
    public function iosTransport(IosTransport $transport): static
    {
        return $this->option('ios_transport', $transport);
    }

    /**
     * Deliver to iOS through the installation's linked Firebase registration.
     */
    public function viaFirebaseOnIos(): static
    {
        return $this->iosTransport(IosTransport::Fcm);
    }

    /**
     * Use a stable key so retries return the original notification instead of sending again.
     */
    public function idempotencyKey(?string $key): static
    {
        if ($key !== null && strlen($key) > 255) {
            throw new InvalidArgumentException('Pushctl idempotency keys may not exceed 255 characters.');
        }

        $this->idempotencyKey = $key;

        return $this;
    }

    public function getIdempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }
}
