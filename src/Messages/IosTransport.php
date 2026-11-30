<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum IosTransport: string
{
    case Apns = 'apns';
    case Fcm = 'fcm';
}
