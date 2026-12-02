<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum FcmPriority: string
{
    case Normal = 'NORMAL';
    case High = 'HIGH';
}
