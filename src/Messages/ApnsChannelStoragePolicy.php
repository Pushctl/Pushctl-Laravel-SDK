<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum ApnsChannelStoragePolicy: int
{
    case NoMessageStorage = 0;
    case MostRecentMessage = 1;
}
