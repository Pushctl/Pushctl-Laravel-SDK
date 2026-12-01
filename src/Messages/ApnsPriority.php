<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum ApnsPriority: int
{
    case PowerSaving = 1;
    case Normal = 5;
    case Immediate = 10;
}
