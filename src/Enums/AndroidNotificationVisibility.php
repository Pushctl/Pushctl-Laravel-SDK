<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidNotificationVisibility: string
{
    case Unspecified = 'VISIBILITY_UNSPECIFIED';
    case Private = 'PRIVATE';
    case Public = 'PUBLIC';
    case Secret = 'SECRET';
}
