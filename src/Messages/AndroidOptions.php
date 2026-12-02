<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;
use Pushctl\PushctlLaravel\Enums\AndroidBadgeIconType;
use Pushctl\PushctlLaravel\Enums\AndroidGroupAlertBehavior;
use Pushctl\PushctlLaravel\Enums\AndroidLiveUpdateEvent;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationCategory;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationPriority;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationVisibility;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\BigPictureStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\BigTextStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\InboxStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\Style;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * Presentation options for the Pushctl Android SDK (`options.android`).
 *
 * @implements Arrayable<array-key, mixed>
 */
final class AndroidOptions implements Arrayable
{
    use Conditionable;
    use HasAttributes;
    use Macroable;

    /**
     * @param  array<array-key, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->attributes = Payload::encode($attributes);
    }

    /**
     * @param  array<array-key, mixed>  $attributes
     */
    public static function make(array $attributes = []): self
    {
        return new self($attributes);
    }

    // Content

    /**
     * Replace the shared title on Android.
     */
    public function title(?string $title): self
    {
        return $this->set('title', $title);
    }

    /**
     * Replace the shared body on Android.
     */
    public function body(?string $body): self
    {
        return $this->set('body', $body);
    }

    public function subtitle(?string $subtitle): self
    {
        return $this->set('subtitle', $subtitle);
    }

    /**
     * Set the accessibility ticker text.
     */
    public function ticker(?string $ticker): self
    {
        return $this->set('ticker', $ticker);
    }

    /**
     * Use a bundled string resource for the title.
     *
     * @param  list<string>  $arguments
     */
    public function titleResource(string $key, array $arguments = []): self
    {
        return $this->set('title_loc_key', $key)->set('title_loc_args', $arguments === [] ? null : $arguments);
    }

    /**
     * Use a bundled string resource for the body.
     *
     * @param  list<string>  $arguments
     */
    public function bodyResource(string $key, array $arguments = []): self
    {
        return $this->set('body_loc_key', $key)->set('body_loc_args', $arguments === [] ? null : $arguments);
    }

    /**
     * Add a fragment of Android 17 semantic body text. Call it once for every fragment.
     */
    public function semanticText(string $text, ?AndroidSemanticStyle $style = null): self
    {
        $fragments = $this->attributes['semantic_text'] ?? [];

        $this->attributes['semantic_text'] = [
            ...(is_array($fragments) ? $fragments : []),
            Payload::filter(['text' => $text, 'semantic_style' => $style?->value]),
        ];

        return $this;
    }

    // Appearance

    /**
     * Set the small icon to a drawable in the app.
     */
    public function icon(?string $drawable): self
    {
        return $this->set('icon', $drawable);
    }

    public function largeIcon(?string $url): self
    {
        return $this->set('large_icon', $url);
    }

    public function image(?string $url): self
    {
        return $this->set('image', $url);
    }

    /**
     * Set the accent color, such as `#035A4A`. Pass `colorized: true` to fill the background.
     */
    public function color(?string $color, ?bool $colorized = null): self
    {
        return $this->set('color', $color)->set('colorized', $colorized);
    }

    /**
     * Use an expanded style, such as big text, inbox, messaging, call, progress, or metric.
     *
     * @param  Style|array<string, mixed>  $style
     */
    public function style(Style|array $style): self
    {
        $this->attributes['style'] = Payload::encode($style instanceof Style ? $style->toArray() : $style);

        return $this;
    }

    public function bigText(string $text, ?string $title = null, ?string $summary = null): self
    {
        return $this->style(BigTextStyle::make($text)->title($title)->summary($summary));
    }

    public function bigPicture(string $image, ?string $title = null, ?string $summary = null): self
    {
        return $this->style(BigPictureStyle::make($image)->title($title)->summary($summary));
    }

    /**
     * @param  list<string>  $lines
     */
    public function inbox(array $lines, ?string $title = null, ?string $summary = null): self
    {
        return $this->style(InboxStyle::make($lines)->title($title)->summary($summary));
    }

    public function badgeIconType(AndroidBadgeIconType $type): self
    {
        return $this->set('badge_icon_type', $type);
    }

    /**
     * Set the launcher badge count. Support depends on the launcher.
     */
    public function notificationCount(int $count): self
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Pushctl notification count must be zero or greater.');
        }

        return $this->set('notification_count', $count);
    }

    // Channel, sound, vibration, and lights

    /**
     * Post to a notification channel registered by the app.
     */
    public function channel(?string $channelId): self
    {
        return $this->set('channel_id', $channelId);
    }

    public function sound(?string $sound): self
    {
        return $this->set('sound', $sound);
    }

    public function defaultSound(bool $enabled = true): self
    {
        return $this->set('default_sound', $enabled);
    }

    /**
     * Set a vibration pattern as durations, such as `['0s', '0.25s', '0.15s']`.
     *
     * @param  list<string>  $timings
     */
    public function vibrate(array $timings): self
    {
        return $this->set('default_vibrate_timings', false)->set('vibrate_timings', $timings);
    }

    public function defaultVibrateTimings(bool $enabled = true): self
    {
        return $this->set('default_vibrate_timings', $enabled);
    }

    /**
     * Blink the notification light. Color components range from 0 to 1.
     *
     * @param  array{red?: int|float, green?: int|float, blue?: int|float, alpha?: int|float}  $color
     */
    public function lights(array $color, string $onDuration, string $offDuration): self
    {
        return $this->set('default_light_settings', false)->set('light_settings', [
            'color' => $color,
            'light_on_duration' => $onDuration,
            'light_off_duration' => $offDuration,
        ]);
    }

    public function defaultLightSettings(bool $enabled = true): self
    {
        return $this->set('default_light_settings', $enabled);
    }

    // Behavior

    /**
     * Identify the notification so a later send can replace or cancel it.
     */
    public function tag(?string $tag): self
    {
        return $this->set('tag', $tag);
    }

    /**
     * Set the notification ID. Combine it with a tag to replace a notification.
     */
    public function id(?int $id): self
    {
        return $this->set('id', $id);
    }

    /**
     * Open an activity with a matching intent filter on tap.
     */
    public function clickAction(?string $action): self
    {
        return $this->set('click_action', $action);
    }

    public function priority(AndroidNotificationPriority $priority): self
    {
        return $this->set('notification_priority', $priority);
    }

    public function visibility(AndroidNotificationVisibility $visibility): self
    {
        return $this->set('visibility', $visibility);
    }

    public function category(AndroidNotificationCategory $category): self
    {
        return $this->set('category', $category);
    }

    /**
     * Keep the notification after the user taps it.
     */
    public function sticky(bool $sticky = true): self
    {
        return $this->set('sticky', $sticky);
    }

    /**
     * Prevent the user from dismissing the notification.
     */
    public function ongoing(bool $ongoing = true): self
    {
        return $this->set('ongoing', $ongoing);
    }

    /**
     * Post without sound or vibration.
     */
    public function silent(bool $silent = true): self
    {
        return $this->set('silent', $silent);
    }

    /**
     * Alert only the first time a notification with this tag or ID is posted.
     */
    public function onlyAlertOnce(bool $once = true): self
    {
        return $this->set('only_alert_once', $once);
    }

    /**
     * Keep the notification off bridged devices such as watches.
     */
    public function localOnly(bool $localOnly = true): self
    {
        return $this->set('local_only', $localOnly);
    }

    /**
     * Dismiss the notification automatically after the given number of milliseconds.
     */
    public function timeoutAfter(int $milliseconds): self
    {
        return $this->set('timeout_after_ms', $milliseconds);
    }

    // Time

    /**
     * Set the event time shown on the notification.
     */
    public function eventTime(DateTimeInterface|string $time): self
    {
        return $this->set('event_time', Payload::date($time));
    }

    public function showWhen(bool $show = true): self
    {
        return $this->set('show_when', $show);
    }

    /**
     * Show a running chronometer from the event time.
     */
    public function chronometer(bool $countDown = false): self
    {
        return $this->set('uses_chronometer', true)->set('chronometer_count_down', $countDown);
    }

    // Grouping

    public function group(?string $group, ?bool $summary = null): self
    {
        return $this->set('group', $group)->set('group_summary', $summary);
    }

    /**
     * Mark this notification as the summary of its group.
     */
    public function groupSummary(bool $summary = true): self
    {
        return $this->set('group_summary', $summary);
    }

    public function groupAlertBehavior(AndroidGroupAlertBehavior $behavior): self
    {
        return $this->set('group_alert_behavior', $behavior);
    }

    public function sortKey(?string $key): self
    {
        return $this->set('sort_key', $key);
    }

    // Conversations

    /**
     * Link the notification to a conversation shortcut published by the app.
     */
    public function shortcut(?string $shortcutId): self
    {
        return $this->set('shortcut_id', $shortcutId);
    }

    /**
     * Show the conversation as a bubble. Uses the shortcut ID when none is given.
     */
    public function bubble(?string $shortcutId = null, ?int $desiredHeight = null, ?bool $autoExpand = null, ?bool $suppressNotification = null): self
    {
        $shortcutId ??= $this->attributes['shortcut_id'] ?? null;

        if (! is_string($shortcutId)) {
            throw new InvalidArgumentException('Pushctl Android bubbles require a conversation shortcut ID.');
        }

        return $this->set('bubble', Payload::filter([
            'shortcut_id' => $shortcutId,
            'desired_height' => $desiredHeight,
            'auto_expand' => $autoExpand,
            'suppress_notification' => $suppressNotification,
        ]));
    }

    // Progress and Live Updates

    /**
     * Show a progress bar.
     */
    public function progress(int $current, int $max = 100): self
    {
        if ($current < 0 || $max < 0) {
            throw new InvalidArgumentException('Pushctl progress values must be zero or greater.');
        }

        return $this->set('progress', ['max' => $max, 'current' => $current]);
    }

    /**
     * Show a progress bar without a known end.
     */
    public function indeterminateProgress(): self
    {
        return $this->set('progress', ['max' => 0, 'current' => 0, 'indeterminate' => true]);
    }

    /**
     * Promote the notification to a Live Update.
     *
     * Reuse the same tag for the start, update, and end events of one activity.
     */
    public function liveUpdate(AndroidLiveUpdateEvent $event, ?string $shortCriticalText = null): self
    {
        return $this->set('live_update', Payload::filter([
            'event' => $event->value,
            'short_critical_text' => $shortCriticalText,
        ]));
    }

    // Actions

    /**
     * Replace the shared buttons on Android.
     */
    public function buttons(Button ...$buttons): self
    {
        return $this->set('buttons', array_map(static fn (Button $button): array => $button->toArray(), array_values($buttons)));
    }

    public function button(Button $button): self
    {
        $buttons = $this->attributes['buttons'] ?? [];
        $this->attributes['buttons'] = [...(is_array($buttons) ? $buttons : []), $button->toArray()];

        return $this;
    }

    /**
     * Allow or prevent Android's automatically generated contextual actions.
     */
    public function allowSystemGeneratedContextualActions(bool $allow = true): self
    {
        return $this->set('allow_system_generated_contextual_actions', $allow);
    }

    /**
     * Set the label of the notification settings link.
     */
    public function settingsText(?string $text): self
    {
        return $this->set('settings_text', $text);
    }
}
