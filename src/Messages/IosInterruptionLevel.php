<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum IosInterruptionLevel: string
{
    case Passive = 'passive';
    case Active = 'active';
    case TimeSensitive = 'time-sensitive';
    case Critical = 'critical';
}
