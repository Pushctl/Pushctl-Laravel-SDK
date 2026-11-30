<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Pushctl;

it('sends an iOS-only badge reset with no shared alert', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['id' => 'notification-1']], 202)]);

    $response = app(Pushctl::class)->send(
        PushctlMessage::create()
            ->platforms(NotificationPlatform::Ios)
            ->iosOptions(new IosOptions(badge: 0))
            ->idempotencyKey('clear-ios-badge'),
        'user-1',
    );

    expect($response->accepted())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/notifications'
        && $request->hasHeader('Idempotency-Key', 'clear-ios-badge')
        && $request['recipients'] === ['user_ids' => ['user-1']]
        && $request['notification']['title'] === null
        && $request['notification']['body'] === null
        && $request['options'] === ['platforms' => ['ios'], 'ios' => ['aps' => ['badge' => 0]]]);
});
