<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidCallKind: string
{
    case Incoming = 'incoming';
    case Ongoing = 'ongoing';
    case Screening = 'screening';
}
