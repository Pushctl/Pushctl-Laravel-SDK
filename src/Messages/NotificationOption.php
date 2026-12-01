<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

/** @internal */
enum NotificationOption: string
{
    case Ttl = 'ttl';
    case Priority = 'priority';
    case CollapseId = 'collapse_id';
    case Sound = 'sound';
    case Badge = 'badge';
    case AndroidChannelId = 'android_channel_id';
    case IosCategory = 'ios_category';
    case Android = 'android';
    case Ios = 'ios';
    case IosTransport = 'ios_transport';
    case Buttons = 'buttons';
    case Background = 'background';
    case Platforms = 'platforms';
    case Localization = 'localization';
    case Fcm = 'fcm';
    case Apns = 'apns';
}
