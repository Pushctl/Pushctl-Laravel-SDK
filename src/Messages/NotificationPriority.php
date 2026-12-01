<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum NotificationPriority: string
{
    case Normal = 'normal';
    case High = 'high';
}
