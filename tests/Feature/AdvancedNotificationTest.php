<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\FcmTarget;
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

it('uses the direct FCM endpoint with one target and optional dry-run validation', function (Closure $makeTarget, string $selector, bool $validateOnly) {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['name' => 'projects/example/messages/test']])]);

    $message = ['data' => ['order_id' => '123'], 'android' => ['direct_boot_ok' => false]];
    $response = app(Pushctl::class)->sendFcm($makeTarget('orders'), $message, validateOnly: $validateOnly);

    expect($response->successful())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/provider-notifications/fcm'
        && $request->hasHeader('Authorization', 'Bearer secret-token')
        && $request->data() === [
            'recipients' => [$selector => 'orders'],
            'fcm' => $message,
            ...($validateOnly ? ['validate_only' => true] : []),
        ]);
})->with([
    'topic' => [fn (string $target): FcmTarget => FcmTarget::topic($target), 'fcm_topic', true],
    'condition' => [fn (string $target): FcmTarget => FcmTarget::condition($target), 'fcm_condition', false],
    'installation' => [fn (string $target): FcmTarget => FcmTarget::installation($target), 'installation_id', false],
]);

it('uses the direct APNs endpoint with a registered target or broadcast channel', function (Closure $makeTarget, string $selector) {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['request_id' => 'apple-request-id']])]);

    $headers = ['apns-expiration' => 0, 'apns-priority' => 5];
    $payload = ['aps' => ['event' => 'end', 'content-state' => ['ready' => true]]];
    $response = app(Pushctl::class)->sendApns($makeTarget('apple-target'), $payload, $headers);

    expect($response->successful())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/provider-notifications/apns'
        && json_decode($request->body(), true, flags: JSON_THROW_ON_ERROR) === [
            'recipients' => [$selector => 'apple-target'],
            'apns' => ['headers' => $headers, 'payload' => $payload],
        ]);
})->with([
    'registered target' => [fn (string $target): ApnsTarget => ApnsTarget::registered($target), 'target_id'],
    'broadcast channel' => [fn (string $target): ApnsTarget => ApnsTarget::channel($target), 'channel_id'],
]);
