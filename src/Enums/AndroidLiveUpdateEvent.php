<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidLiveUpdateEvent: string
{
    case Start = 'start';
    case Update = 'update';
    case End = 'end';
}
