<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use Closure;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * @mixin PushctlMessage
 */
trait HasPlatformOptions
{
    /**
     * Configure how the Pushctl Android SDK presents the notification.
     *
     * @param  (Closure(AndroidOptions): mixed)|AndroidOptions|array<string, mixed>  $options
     */
    public function android(Closure|AndroidOptions|array $options): static
    {
        $android = AndroidOptions::make($this->platformOptions('android'));

        match (true) {
            $options instanceof Closure => $options($android),
            $options instanceof AndroidOptions => $android->merge($options->toArray()),
            default => $android->merge($options),
        };

        return $this->option('android', $android->toArray() ?: null);
    }

    /**
     * Configure the Apple payload, attachments, and actions for iOS.
     *
     * @param  (Closure(IosOptions): mixed)|IosOptions|array<string, mixed>  $options
     */
    public function ios(Closure|IosOptions|array $options): static
    {
        $ios = IosOptions::make($this->platformOptions('ios'));

        match (true) {
            $options instanceof Closure => $options($ios),
            $options instanceof IosOptions => $ios->merge($options->toArray()),
            default => $ios->merge($options),
        };

        return $this->option('ios', $ios->toArray() ?: null);
    }

    /**
     * Set the original `platform_overrides` format used before the typed platform options.
     *
     * @param  array<string, mixed>  $android
     * @param  array<string, mixed>  $ios
     */
    public function platformOverrides(array $android = [], array $ios = []): static
    {
        return $this
            ->option('platform_overrides.android', $android === [] ? null : Payload::encode($android))
            ->option('platform_overrides.ios', $ios === [] ? null : Payload::encode($ios));
    }

    /**
     * @param  'android'|'ios'  $platform
     * @return array<array-key, mixed>
     */
    private function platformOptions(string $platform): array
    {
        $options = $this->options[$platform] ?? [];

        return is_array($options) ? $options : [];
    }
}
