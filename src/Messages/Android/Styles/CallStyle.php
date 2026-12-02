<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidCallKind;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Messages\Android\Person;

/**
 * A call notification. The action IDs refer to buttons on the same notification.
 */
final class CallStyle extends Style
{
    public static function incoming(Person $caller, string $answerAction = 'answer', string $declineAction = 'decline'): self
    {
        return self::make(AndroidCallKind::Incoming, $caller)
            ->set('answer_action', $answerAction)
            ->set('decline_action', $declineAction);
    }

    public static function ongoing(Person $caller, string $hangUpAction = 'hang_up'): self
    {
        return self::make(AndroidCallKind::Ongoing, $caller)->set('hang_up_action', $hangUpAction);
    }

    public static function screening(Person $caller, string $answerAction = 'answer', string $hangUpAction = 'hang_up'): self
    {
        return self::make(AndroidCallKind::Screening, $caller)
            ->set('answer_action', $answerAction)
            ->set('hang_up_action', $hangUpAction);
    }

    public static function make(AndroidCallKind $kind, Person $caller): self
    {
        return (new self(AndroidNotificationStyle::Call))->set('kind', $kind)->set('person', $caller);
    }

    public function video(bool $video = true): self
    {
        return $this->set('is_video', $video);
    }

    /**
     * Show verification details about the caller.
     */
    public function verification(string $text, ?string $icon = null): self
    {
        return $this->set('verification_text', $text)->set('verification_icon', $icon);
    }

    public function buttonColors(?string $answer = null, ?string $decline = null): self
    {
        return $this->set('answer_button_color', $answer)->set('decline_button_color', $decline);
    }
}
