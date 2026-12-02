<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Enums;

enum AndroidCallKind: string
{
    case Incoming = 'incoming';
    case Ongoing = 'ongoing';
    case Screening = 'screening';
}
