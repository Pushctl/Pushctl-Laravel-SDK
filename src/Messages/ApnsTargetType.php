<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

enum ApnsTargetType: string
{
    case LiveActivityStart = 'live_activity_start';
    case LiveActivityUpdate = 'live_activity_update';
    case NowPlayingStart = 'now_playing_start';
    case NowPlayingUpdate = 'now_playing_update';
    case Voip = 'voip';
    case PushToTalk = 'pushtotalk';
    case FileProvider = 'fileprovider';
    case Location = 'location';
    case Widgets = 'widgets';
    case Controls = 'controls';
    case Accessory = 'accessory';
    case Complication = 'complication';
    case Mdm = 'mdm';
    case WalletPass = 'wallet_pass';
}
