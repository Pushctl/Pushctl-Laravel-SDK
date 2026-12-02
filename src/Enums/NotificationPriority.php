<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum NotificationPriority: string
{
    case Normal = 'normal';
    case High = 'high';
}
