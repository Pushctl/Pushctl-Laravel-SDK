<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidActionEmphasisHint: string
{
    case Auto = 'auto';
    case Primary = 'primary';
    case Secondary = 'secondary';
}
