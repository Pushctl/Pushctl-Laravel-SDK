<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use Pushctl\PushctlLaravel\Enums\AndroidLiveUpdateEvent;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * Android Live Updates: an ongoing notification that is updated in place.
 *
 * @mixin PushctlMessage
 */
trait HasLiveUpdates
{
    /**
     * Start a Live Update. Use the same key for its updates and its end.
     */
    public function startLiveUpdate(string $key, ?string $shortText = null): static
    {
        return $this->liveUpdate(AndroidLiveUpdateEvent::Start, $key, $shortText);
    }

    /**
     * Update a running Live Update in place without alerting again.
     */
    public function updateLiveUpdate(string $key, ?string $shortText = null): static
    {
        return $this->liveUpdate(AndroidLiveUpdateEvent::Update, $key, $shortText)
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->onlyAlertOnce());
    }

    /**
     * End a Live Update and remove it from the device.
     */
    public function endLiveUpdate(string $key): static
    {
        return $this->liveUpdate(AndroidLiveUpdateEvent::End, $key);
    }

    /**
     * Show an Android progress bar.
     */
    public function progress(int $current, int $max = 100): static
    {
        return $this->android(fn (AndroidOptions $android): AndroidOptions => $android->progress($current, $max));
    }

    /**
     * Show an Android progress bar without a known end.
     */
    public function indeterminateProgress(): static
    {
        return $this->android(fn (AndroidOptions $android): AndroidOptions => $android->indeterminateProgress());
    }

    private function liveUpdate(AndroidLiveUpdateEvent $event, string $key, ?string $shortText = null): static
    {
        return $this->android(fn (AndroidOptions $android): AndroidOptions => $android
            ->tag($key)
            ->liveUpdate($event, $shortText));
    }
}
