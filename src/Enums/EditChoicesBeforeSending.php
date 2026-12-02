<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum EditChoicesBeforeSending: string
{
    case Auto = 'auto';
    case Disabled = 'disabled';
    case Enabled = 'enabled';
}
