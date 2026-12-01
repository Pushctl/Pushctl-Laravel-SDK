<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum FcmNotificationProxy: string
{
    case Unspecified = 'PROXY_UNSPECIFIED';
    case Allow = 'ALLOW';
    case Deny = 'DENY';
    case IfPriorityLowered = 'IF_PRIORITY_LOWERED';
}
