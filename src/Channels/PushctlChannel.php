<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Channels;

use Illuminate\Http\Client\Response;
use Illuminate\Notifications\Notification;
use LogicException;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Pushctl;
use Pushctl\PushctlLaravel\Support\Recipients;

final readonly class PushctlChannel
{
    public function __construct(private Pushctl $pushctl) {}

    /**
     * Send the notification to the notifiable's external Pushctl user IDs.
     */
    public function send(object $notifiable, Notification $notification): ?Response
    {
        if (! method_exists($notification, 'toPushctl')) {
            throw new LogicException(sprintf('Notification [%s] must define a toPushctl method.', $notification::class));
        }

        $message = $notification->toPushctl($notifiable);

        if (! $message instanceof PushctlMessage) {
            throw new LogicException(sprintf('Notification [%s] must return a PushctlMessage from toPushctl.', $notification::class));
        }

        if (! method_exists($notifiable, 'routeNotificationFor')) {
            throw new LogicException(sprintf('Notifiable [%s] must define a routeNotificationFor method.', $notifiable::class));
        }

        $userIds = Recipients::from($notifiable->routeNotificationFor('pushctl', $notification));

        if ($userIds === []) {
            return null;
        }

        return $this->pushctl->send($message, $userIds);
    }
}
