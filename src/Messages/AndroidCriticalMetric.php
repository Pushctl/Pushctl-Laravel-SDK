<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidCriticalMetric: int
{
    case Disabled = -1;
    case First = 0;
    case Second = 1;
    case Third = 2;
}
