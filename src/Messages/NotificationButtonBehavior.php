<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum NotificationButtonBehavior: string
{
    case Open = 'open';
    case Background = 'background';
}
