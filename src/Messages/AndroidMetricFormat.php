<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidMetricFormat: string
{
    case Automatic = 'automatic';
    case LongDate = 'long_date';
    case ShortDate = 'short_date';
    case Adaptive = 'adaptive';
    case Chronometer = 'chronometer';
}
