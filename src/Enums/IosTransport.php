<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum IosTransport: string
{
    case Apns = 'apns';
    case Fcm = 'fcm';
}
