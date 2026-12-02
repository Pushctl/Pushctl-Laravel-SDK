<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * @mixin PushctlMessage
 */
trait HasContent
{
    /**
     * Set the notification title.
     */
    public function title(?string $title): static
    {
        $this->notification['title'] = $title;

        return $this;
    }

    /**
     * Set the notification body.
     */
    public function body(?string $body): static
    {
        $this->notification['body'] = $body;

        return $this;
    }

    /**
     * Show a subtitle on Android and iOS.
     */
    public function subtitle(string $subtitle): static
    {
        return $this
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->subtitle($subtitle))
            ->ios(fn (IosOptions $ios): IosOptions => $ios->subtitle($subtitle));
    }

    /**
     * Show a rich image. Requires the iOS Notification Service Extension on iOS.
     */
    public function imageUrl(?string $url): static
    {
        $this->notification['image_url'] = $url;

        return $this;
    }

    /**
     * Pass a URL, such as a deep link, to the app when the notification is tapped.
     */
    public function actionUrl(?string $url): static
    {
        $this->notification['action_url'] = $url;

        return $this;
    }

    /**
     * Replace the custom data sent to the app.
     *
     * @param  array<string, mixed>  $data
     */
    public function data(array $data): static
    {
        $this->data = Payload::encode($data);

        return $this;
    }

    /**
     * Add a custom data value sent to the app.
     */
    public function with(string $key, mixed $value): static
    {
        $this->data[$key] = Payload::value($value);

        return $this;
    }

    /**
     * Translate the title and body for one locale, such as `nl` or `en-GB`.
     */
    public function translate(string $locale, ?string $title = null, ?string $body = null): static
    {
        return $this
            ->option('localization.title.'.$locale, $title)
            ->option('localization.body.'.$locale, $body);
    }

    /**
     * Use this locale when an installation's locale has no translation.
     */
    public function defaultLocale(string $locale): static
    {
        return $this->option('localization.default_locale', $locale);
    }

    /**
     * Set translations keyed by locale and the locale to fall back to.
     *
     * @param  array<string, string>  $title
     * @param  array<string, string>  $body
     */
    public function localization(array $title = [], array $body = [], ?string $defaultLocale = null): static
    {
        foreach ($title as $locale => $text) {
            $this->option('localization.title.'.$locale, $text);
        }

        foreach ($body as $locale => $text) {
            $this->option('localization.body.'.$locale, $text);
        }

        return $this->option('localization.default_locale', $defaultLocale);
    }
}
