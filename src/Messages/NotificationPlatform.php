<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum NotificationPlatform: string
{
    case Android = 'android';
    case Ios = 'ios';
}
