<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidSemanticAction: string
{
    case None = 'none';
    case Reply = 'reply';
    case MarkAsRead = 'mark_as_read';
    case MarkAsUnread = 'mark_as_unread';
    case Delete = 'delete';
    case Archive = 'archive';
    case Mute = 'mute';
    case Unmute = 'unmute';
    case ThumbsUp = 'thumbs_up';
    case ThumbsDown = 'thumbs_down';
    case Call = 'call';
    case Play = 'play';
    case Pause = 'pause';
    case Stop = 'stop';
}
