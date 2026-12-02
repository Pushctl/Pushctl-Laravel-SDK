<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum ApnsPushType: string
{
    case Alert = 'alert';
    case Background = 'background';
}
