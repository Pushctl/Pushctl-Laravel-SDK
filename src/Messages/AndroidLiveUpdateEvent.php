<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidLiveUpdateEvent: string
{
    case Start = 'start';
    case Update = 'update';
    case End = 'end';
}
