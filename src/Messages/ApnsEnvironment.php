<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum ApnsEnvironment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';
}
