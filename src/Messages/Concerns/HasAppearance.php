<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use InvalidArgumentException;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @mixin PushctlMessage
 */
trait HasAppearance
{
    /**
     * Play a sound bundled with the app, or `default`.
     */
    public function sound(string $sound): static
    {
        return $this->option('sound', $sound);
    }

    /**
     * Set the absolute badge count. Zero clears the badge.
     */
    public function badge(int $badge): static
    {
        if ($badge < 0) {
            throw new InvalidArgumentException('Pushctl badge must be zero or greater.');
        }

        return $this->option('badge', $badge);
    }

    public function clearBadge(): static
    {
        return $this->badge(0);
    }

    /**
     * Group related notifications: an Android group and an iOS thread.
     */
    public function group(string $group): static
    {
        return $this
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->group($group))
            ->ios(fn (IosOptions $ios): IosOptions => $ios->threadId($group));
    }

    /**
     * Post to an Android notification channel registered by the app.
     */
    public function androidChannelId(string $channelId): static
    {
        return $this->option('android_channel_id', $channelId);
    }

    /**
     * Use an iOS notification category registered by the app.
     */
    public function iosCategory(string $category): static
    {
        return $this->option('ios_category', $category);
    }
}
