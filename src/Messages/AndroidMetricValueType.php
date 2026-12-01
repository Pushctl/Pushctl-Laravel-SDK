<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidMetricValueType: string
{
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Text = 'text';
    case Date = 'date';
    case Time = 'time';
    case Timer = 'timer';
    case Stopwatch = 'stopwatch';
    case PausedTimer = 'paused_timer';
    case PausedStopwatch = 'paused_stopwatch';
}
