<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Facades;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Facade;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\FcmTarget;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @method static Response send(PushctlMessage $message, string|array<mixed> $recipients)
 * @method static Response sendFcm(FcmTarget $target, array<string, mixed> $message, bool $validateOnly = false)
 * @method static Response sendApns(ApnsTarget $target, array<string, mixed> $payload, array<string, string|int> $headers = [])
 *
 * @see \Pushctl\PushctlLaravel\Pushctl
 */
class Pushctl extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Pushctl\PushctlLaravel\Pushctl::class;
    }
}
