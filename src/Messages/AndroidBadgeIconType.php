<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidBadgeIconType: string
{
    case None = 'none';
    case Small = 'small';
    case Large = 'large';
}
