<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidActionEmphasisHint: string
{
    case Auto = 'auto';
    case Primary = 'primary';
    case Secondary = 'secondary';
}
