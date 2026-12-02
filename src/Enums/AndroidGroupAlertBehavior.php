<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidGroupAlertBehavior: string
{
    case All = 'all';
    case Summary = 'summary';
    case Children = 'children';
}
