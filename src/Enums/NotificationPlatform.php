<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum NotificationPlatform: string
{
    case Android = 'android';
    case Ios = 'ios';
}
