<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;
use Pushctl\PushctlLaravel\Enums\ApnsPriority;
use Pushctl\PushctlLaravel\Enums\ApnsPushType;
use Pushctl\PushctlLaravel\Enums\IosInterruptionLevel;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * Apple presentation options, attachments, and actions (`options.ios`).
 *
 * @implements Arrayable<array-key, mixed>
 */
final class IosOptions implements Arrayable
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

    /**
     * Set any `aps` dictionary key, such as `target-content-id`.
     */
    public function aps(string $key, mixed $value): self
    {
        return $this->set('aps.'.$key, $value);
    }

    // Alert

    /**
     * Use a plain string as the alert.
     */
    public function alert(string $alert): self
    {
        return $this->aps('alert', $alert);
    }

    /**
     * Replace the shared title on iOS.
     */
    public function title(?string $title): self
    {
        return $this->alertField('title', $title);
    }

    public function subtitle(?string $subtitle): self
    {
        return $this->alertField('subtitle', $subtitle);
    }

    /**
     * Replace the shared body on iOS.
     */
    public function body(?string $body): self
    {
        return $this->alertField('body', $body);
    }

    public function launchImage(?string $image): self
    {
        return $this->alertField('launch-image', $image);
    }

    /**
     * Use a localized string from the app bundle for the title.
     *
     * @param  list<string>  $arguments
     */
    public function titleResource(string $key, array $arguments = []): self
    {
        return $this->alertField('title-loc-key', $key)->alertField('title-loc-args', $arguments === [] ? null : $arguments);
    }

    /**
     * Use a localized string from the app bundle for the subtitle.
     *
     * @param  list<string>  $arguments
     */
    public function subtitleResource(string $key, array $arguments = []): self
    {
        return $this->alertField('subtitle-loc-key', $key)->alertField('subtitle-loc-args', $arguments === [] ? null : $arguments);
    }

    /**
     * Use a localized string from the app bundle for the body.
     *
     * @param  list<string>  $arguments
     */
    public function bodyResource(string $key, array $arguments = []): self
    {
        return $this->alertField('loc-key', $key)->alertField('loc-args', $arguments === [] ? null : $arguments);
    }

    // Badge and sound

    /**
     * Set the absolute badge count. Zero clears the badge.
     */
    public function badge(int $badge): self
    {
        if ($badge < 0) {
            throw new InvalidArgumentException('Pushctl badge must be zero or greater.');
        }

        return $this->aps('badge', $badge);
    }

    public function clearBadge(): self
    {
        return $this->badge(0);
    }

    public function sound(?string $sound): self
    {
        return $this->aps('sound', $sound);
    }

    /**
     * Play a critical alert sound. Requires Apple's Critical Alerts entitlement.
     */
    public function criticalSound(string $name = 'default', ?float $volume = null): self
    {
        if ($volume !== null && (! is_finite($volume) || $volume < 0 || $volume > 1)) {
            throw new InvalidArgumentException('Pushctl critical sound volume must be between zero and one.');
        }

        return $this->aps('sound', Payload::filter(['critical' => 1, 'name' => $name, 'volume' => $volume]));
    }

    // Grouping and routing

    /**
     * Group notifications in Notification Center.
     */
    public function threadId(?string $threadId): self
    {
        return $this->aps('thread-id', $threadId);
    }

    /**
     * Use a notification category registered by the app.
     */
    public function category(?string $category): self
    {
        return $this->aps('category', $category);
    }

    /**
     * Route the notification to a matching app scene.
     */
    public function targetContentId(?string $id): self
    {
        return $this->aps('target-content-id', $id);
    }

    // Prominence

    public function interruptionLevel(IosInterruptionLevel $level): self
    {
        return $this->aps('interruption-level', $level);
    }

    /**
     * Deliver without sound or lighting up the screen.
     */
    public function passive(): self
    {
        return $this->interruptionLevel(IosInterruptionLevel::Passive);
    }

    /**
     * Break through Focus. Requires the Time Sensitive Notifications capability.
     */
    public function timeSensitive(): self
    {
        return $this->interruptionLevel(IosInterruptionLevel::TimeSensitive);
    }

    /**
     * Break through Focus and the mute switch. Requires the Critical Alerts entitlement.
     */
    public function critical(string $sound = 'default', ?float $volume = null): self
    {
        return $this->interruptionLevel(IosInterruptionLevel::Critical)->criticalSound($sound, $volume);
    }

    /**
     * Rank the notification in the summary, from 0 to 1.
     */
    public function relevanceScore(float $score): self
    {
        if (! is_finite($score) || $score < 0 || $score > 1) {
            throw new InvalidArgumentException('Pushctl notification relevance score must be between zero and one.');
        }

        return $this->aps('relevance-score', $score);
    }

    /**
     * Match the notification to a Focus filter defined by the app.
     */
    public function filterCriteria(?string $criteria): self
    {
        return $this->aps('filter-criteria', $criteria);
    }

    // Processing

    /**
     * Wake the app in the background.
     */
    public function contentAvailable(bool $available = true): self
    {
        return $this->aps('content-available', (int) $available);
    }

    /**
     * Let the Notification Service Extension modify the notification.
     */
    public function mutableContent(bool $mutable = true): self
    {
        return $this->aps('mutable-content', (int) $mutable);
    }

    // Attachments and actions

    /**
     * Attach media. Requires the Pushctl Notification Service Extension.
     */
    public function attachment(IosAttachment|string $attachment): self
    {
        $attachment = is_string($attachment) ? new IosAttachment($attachment) : $attachment;
        $attachments = $this->attributes['attachments'] ?? [];
        $this->attributes['attachments'] = [...(is_array($attachments) ? $attachments : []), $attachment->toArray()];

        return $this;
    }

    /**
     * Replace the shared buttons on iOS. Requires the Notification Service Extension.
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

    // APNs headers

    /**
     * Set a supported APNs request header, such as `apns-collapse-id`.
     */
    public function header(string $name, string|int|ApnsPriority|ApnsPushType|null $value): self
    {
        return $this->set('headers.'.$name, $value);
    }

    public function pushType(ApnsPushType $type): self
    {
        return $this->header('apns-push-type', $type);
    }

    public function apnsPriority(ApnsPriority $priority): self
    {
        return $this->header('apns-priority', $priority);
    }

    /**
     * Stop delivery attempts after the given time. Zero means attempt once.
     */
    public function expiresAt(DateTimeInterface|int $expiration): self
    {
        return $this->header('apns-expiration', $expiration instanceof DateTimeInterface ? $expiration->getTimestamp() : $expiration);
    }

    private function alertField(string $key, mixed $value): self
    {
        $alert = data_get($this->attributes, 'aps.alert');

        if (is_string($alert)) {
            $this->aps('alert', ['body' => $alert]);
        }

        return $this->aps('alert.'.$key, $value);
    }
}
