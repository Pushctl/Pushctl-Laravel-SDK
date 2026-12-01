<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidNotificationStyle: string
{
    case BigText = 'big_text';
    case BigPicture = 'big_picture';
    case Inbox = 'inbox';
    case Messaging = 'messaging';
    case Call = 'call';
    case Progress = 'progress';
    case Metric = 'metric';
}
