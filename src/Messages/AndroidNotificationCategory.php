<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum AndroidNotificationCategory: string
{
    case Alarm = 'alarm';
    case Call = 'call';
    case Email = 'email';
    case Error = 'err';
    case Event = 'event';
    case LocationSharing = 'location_sharing';
    case Message = 'msg';
    case MissedCall = 'missed_call';
    case Navigation = 'navigation';
    case Progress = 'progress';
    case Promo = 'promo';
    case Recommendation = 'recommendation';
    case Reminder = 'reminder';
    case Service = 'service';
    case Social = 'social';
    case Status = 'status';
    case Stopwatch = 'stopwatch';
    case Transport = 'transport';
    case Voicemail = 'voicemail';
    case Workout = 'workout';
}
