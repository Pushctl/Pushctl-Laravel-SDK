<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use DateTimeInterface;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Messages\Android\Person;
use Pushctl\PushctlLaravel\Support\Payload;

final class MessagingStyle extends Style
{
    /**
     * @param  Person  $user  The person on this device.
     */
    public static function make(Person $user): self
    {
        return (new self(AndroidNotificationStyle::Messaging))->set('person', $user);
    }

    public function conversationTitle(?string $title): self
    {
        return $this->set('conversation_title', $title);
    }

    public function groupConversation(bool $group = true): self
    {
        return $this->set('group_conversation', $group);
    }

    /**
     * Add a message. Omit the sender for messages sent by the user on this device.
     */
    public function message(string $text, DateTimeInterface|string|int $timestamp, ?Person $sender = null): self
    {
        $messages = $this->attributes['messages'] ?? [];

        $this->attributes['messages'] = [...(is_array($messages) ? $messages : []), Payload::filter([
            'text' => $text,
            'timestamp' => $timestamp instanceof DateTimeInterface ? Payload::date($timestamp) : $timestamp,
            'person' => $sender?->toArray(),
        ])];

        return $this;
    }
}
