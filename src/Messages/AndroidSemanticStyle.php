<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidSemanticStyle: string
{
    case Unspecified = 'unspecified';
    case Info = 'info';
    case Safe = 'safe';
    case Caution = 'caution';
    case Danger = 'danger';
}
