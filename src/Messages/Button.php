<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use InvalidArgumentException;
use Pushctl\PushctlLaravel\Enums\AndroidActionEmphasisHint;
use Pushctl\PushctlLaravel\Enums\AndroidActionStyleHint;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticAction;
use Pushctl\PushctlLaravel\Enums\EditChoicesBeforeSending;
use Pushctl\PushctlLaravel\Enums\NotificationButtonBehavior;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;
use Pushctl\PushctlLaravel\Support\Payload;
use stdClass;

/**
 * An action button. The receiving app handles the button by its ID.
 *
 * @implements Arrayable<array-key, mixed>
 */
final class Button implements Arrayable
{
    use Conditionable;
    use HasAttributes;

    public function __construct(string $id, string $text)
    {
        if (trim($id) === '' || trim($text) === '') {
            throw new InvalidArgumentException('Pushctl notification buttons require an ID and text.');
        }

        $this->attributes = ['id' => $id, 'text' => $text];
    }

    /**
     * Create a button that uses the platform's default behavior.
     */
    public static function make(string $id, string $text): self
    {
        return new self($id, $text);
    }

    /**
     * Create a button that brings the app to the foreground.
     */
    public static function open(string $id, string $text, ?string $url = null): self
    {
        return self::make($id, $text)->behavior(NotificationButtonBehavior::Open)->url($url);
    }

    /**
     * Create a button that the app handles without opening.
     */
    public static function background(string $id, string $text): self
    {
        return self::make($id, $text)->behavior(NotificationButtonBehavior::Background);
    }

    /**
     * Create a background button with an inline text reply.
     */
    public static function reply(string $id, string $text, ?string $placeholder = null, ?string $buttonText = null): self
    {
        return self::background($id, $text)->input($placeholder, $buttonText);
    }

    /**
     * Pass a URL to the app's action handler.
     */
    public function url(?string $url): self
    {
        return $this->set('url', $url);
    }

    /**
     * Set an Android drawable name, an iOS template image, or an `sf:` SF Symbol.
     */
    public function icon(?string $icon): self
    {
        return $this->set('icon', $icon);
    }

    public function behavior(NotificationButtonBehavior $behavior): self
    {
        return $this->set('behavior', $behavior);
    }

    /**
     * Use the operating system's destructive styling on iOS.
     */
    public function destructive(bool $destructive = true): self
    {
        return $this->set('destructive', $destructive);
    }

    /**
     * Require the device to be unlocked before the action runs.
     */
    public function requiresAuthentication(bool $required = true): self
    {
        return $this->set('authentication_required', $required);
    }

    /**
     * Accept an inline text reply. Omit both labels to use the system defaults.
     */
    public function input(?string $placeholder = null, ?string $buttonText = null): self
    {
        $input = $this->attributes['input'] ?? [];
        $input = Payload::filter([
            ...(is_array($input) ? $input : []),
            'placeholder' => $placeholder,
            'button_text' => $buttonText,
        ]);

        $this->attributes['input'] = $input === [] ? new stdClass : $input;

        return $this;
    }

    /**
     * Offer preset replies on Android.
     *
     * @param  list<string>  $choices
     */
    public function choices(array $choices, bool $allowFreeFormInput = true, ?EditChoicesBeforeSending $editBeforeSending = null): self
    {
        $input = $this->attributes['input'] ?? [];

        $this->attributes['input'] = Payload::filter([
            ...(is_array($input) ? $input : []),
            'choices' => $choices,
            'allow_free_form_input' => $allowFreeFormInput,
            'edit_choices_before_sending' => $editBeforeSending?->value,
        ]);

        return $this;
    }

    /**
     * Describe the action's purpose to Android, such as reply or archive.
     */
    public function semanticAction(AndroidSemanticAction $action): self
    {
        return $this->set('android.semantic_action', $action);
    }

    /**
     * Allow or prevent Android's automatically generated reply suggestions.
     */
    public function allowGeneratedReplies(bool $allow = true): self
    {
        return $this->set('android.allow_generated_replies', $allow);
    }

    /**
     * Mark the action as specific to the message content on Android.
     */
    public function contextual(bool $contextual = true): self
    {
        return $this->set('android.contextual', $contextual);
    }

    /**
     * Set the Android 17 action emphasis and appearance hints.
     */
    public function hints(?AndroidActionEmphasisHint $emphasis = null, ?AndroidActionStyleHint $style = null): self
    {
        return $this->set('android.emphasis_hint', $emphasis)->set('android.style_hint', $style);
    }
}
