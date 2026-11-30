<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Pushctl\PushctlLaravel\Messages\ApnsChannelStoragePolicy;
use Pushctl\PushctlLaravel\Messages\ApnsEnvironment;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\ApnsTargetType;
use Pushctl\PushctlLaravel\Messages\FcmTarget;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\IosTransport;
use Pushctl\PushctlLaravel\Messages\LiveActivity;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\NowPlayingSession;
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

it('uses the direct FCM endpoint with one target and optional dry-run validation', function (Closure $makeTarget, string $selector, bool $validateOnly, bool $ios = false) {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['name' => 'projects/example/messages/test']])]);

    $message = $ios
        ? ['apns' => ['payload' => ['aps' => ['badge' => 0]]]]
        : ['data' => ['order_id' => '123'], 'android' => ['direct_boot_ok' => false]];
    $response = app(Pushctl::class)->sendFcm(
        $makeTarget('orders'),
        $message,
        validateOnly: $validateOnly,
        fcmPlatform: $ios ? NotificationPlatform::Ios : null,
    );

    expect($response->successful())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/provider-notifications/fcm'
        && $request->hasHeader('Authorization', 'Bearer secret-token')
        && $request->data() === [
            'recipients' => [$selector => 'orders'],
            'fcm' => $message,
            ...($validateOnly ? ['validate_only' => true] : []),
            ...($ios ? ['fcm_platform' => 'ios'] : []),
        ]);
})->with([
    'topic' => [fn (string $target): FcmTarget => FcmTarget::topic($target), 'fcm_topic', true],
    'iOS Firebase topic' => [fn (string $target): FcmTarget => FcmTarget::topic($target), 'fcm_topic', true, true],
    'condition' => [fn (string $target): FcmTarget => FcmTarget::condition($target), 'fcm_condition', false],
    'installation' => [fn (string $target): FcmTarget => FcmTarget::installation($target), 'installation_id', false],
]);

it('sends iOS notifications through Firebase with Apple options', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['id' => 'notification-1']], 202)]);

    $fcm = ['apns' => ['fcm_options' => ['analytics_label' => 'ios_orders']]];
    $message = PushctlMessage::create('Order ready')
        ->platforms(NotificationPlatform::Ios)
        ->iosTransport(IosTransport::Fcm)
        ->fcm($fcm);

    expect(app(Pushctl::class)->send($message, 'user-1')->accepted())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->data()['options'] === [
        'platforms' => ['ios'],
        'ios_transport' => 'fcm',
        'fcm' => $fcm,
    ]);
});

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

it('sends an ordinary native APNs payload directly to an iOS installation', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');
    $endpoint = 'https://pushctl.example/api/v1/provider-notifications/apns';

    Http::preventStrayRequests();
    Http::fake([$endpoint => Http::response(['data' => ['request_id' => 'apple-request-id']])]);

    $payload = [
        'aps' => [
            'alert' => ['title' => 'Order ready', 'subtitle' => 'Pickup', 'body' => 'Show your order number at the counter.'],
            'category' => 'ORDER_READY',
            'badge' => 0,
        ],
        'order_id' => '123',
        'metadata' => (object) [],
        'items' => [],
    ];
    $response = app(Pushctl::class)->sendApns(ApnsTarget::installation('iphone-installation'), $payload);

    expect($response->json('data.request_id'))->toBe('apple-request-id');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === $endpoint
        && $request->hasHeader('Authorization', 'Bearer secret-token')
        && $request->body() === json_encode([
            'recipients' => ['installation_id' => 'iphone-installation'],
            'apns' => ['headers' => (object) [], 'payload' => $payload],
        ], JSON_THROW_ON_ERROR));
});

it('creates an APNs channel using the selected storage policy', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['channel_id' => 'a/b+c==']])]);

    $response = app(Pushctl::class)->createApnsChannel(ApnsChannelStoragePolicy::MostRecentMessage, '55155cae-bd79-464b-be8d-ae2da06ce215');

    expect($response->json('data.channel_id'))->toBe('a/b+c==');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/provider-notifications/apns/channels'
        && $request->method() === 'POST'
        && $request->data() === ['storage_policy' => 1, 'request_id' => '55155cae-bd79-464b-be8d-ae2da06ce215']);
});

it('queries APNs channels without putting their identifiers in a path segment', function (Closure $operation, string $method, array $query) {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => []])]);

    $response = $operation(app(Pushctl::class));

    expect($response->successful())->toBeTrue();

    Http::assertSent(function (Request $request) use ($method, $query): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $parameters);

        return $request->method() === $method
            && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/provider-notifications/apns/channels'
            && $parameters === $query;
    });
})->with([
    'list' => [fn (Pushctl $client): Response => $client->listApnsChannels('request'), 'GET', ['request_id' => 'request']],
    'inspect' => [fn (Pushctl $client): Response => $client->getApnsChannel('a/b+c=='), 'GET', ['channel_id' => 'a/b+c==']],
    'delete' => [fn (Pushctl $client): Response => $client->deleteApnsChannel('a/b+c==', 'request'), 'DELETE', ['channel_id' => 'a/b+c==', 'request_id' => 'request']],
]);

it('sends Live Activity updates through the selected APNs channel', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::fake(['pushctl.example/*' => Http::response(['data' => ['request_id' => 'apple-request-id']])]);

    app(Pushctl::class)->sendLiveActivity(
        ApnsTarget::channel('a/b+c=='),
        LiveActivity::update([], timestamp: 1_800_000_000, staleDate: 1_800_000_060),
        headers: ['apns-priority' => 5],
    );

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/provider-notifications/apns'
        && $request->body() === json_encode([
            'recipients' => ['channel_id' => 'a/b+c=='],
            'apns' => [
                'headers' => ['apns-push-type' => 'liveactivity', 'apns-priority' => 5],
                'payload' => ['aps' => [
                    'timestamp' => 1_800_000_000,
                    'event' => 'update',
                    'content-state' => (object) [],
                    'stale-date' => 1_800_000_060,
                ]],
            ],
        ], JSON_THROW_ON_ERROR));
});

it('registers, lists and deletes server-managed Apple push targets', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');
    $base = 'https://pushctl.example/api/v1/provider-notifications/apns/targets';
    $target = ['id' => '01JVTEST7QY5V4DPM8AB0W9K3H', 'target_id' => 'device-456', 'type' => 'mdm'];

    Http::fake([
        $base.'/device-456' => Http::sequence()->push(['data' => $target], 201)->push(null, 204),
        $base.'*' => Http::response(['data' => [$target]]),
        'https://pushctl.example/api/v1/installations/installation-1/push-targets*' => Http::response(['data' => [$target]]),
    ]);

    $client = app(Pushctl::class);
    expect($client->registerApnsTarget('device-456', ApnsTargetType::Mdm, 'opaque-apple-token')->json('data'))->toBe($target)
        ->and($client->listApnsTargets(page: 2)->json('data'))->toBe([$target])
        ->and($client->listInstallationApnsTargets('installation-1')->json('data'))->toBe([$target])
        ->and($client->deleteApnsTarget('device-456')->noContent())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === $base.'/device-456'
        && $request->data() === ['type' => 'mdm', 'identifier' => 'opaque-apple-token']);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && $request->url() === $base.'?page=2');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === $base.'/device-456');
});

it('registers and sends to a Now Playing session target in the selected APNs environment', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');
    $endpoint = 'https://pushctl.example/api/v1/provider-notifications/apns';
    $targetId = '01JVTEST7QY5V4DPM8AB0W9K3H';

    Http::preventStrayRequests();
    Http::fake([
        $endpoint.'/targets/media-session' => Http::response(['data' => ['id' => $targetId]], 201),
        $endpoint => Http::response(['data' => ['request_id' => 'apple-request-id']]),
    ]);

    $client = app(Pushctl::class);
    $registeredTarget = $client->registerApnsTarget('media-session', ApnsTargetType::NowPlayingUpdate, 'opaque-session-token');
    expect($registeredTarget->json('data.id'))->toBe($targetId);

    $response = $client->sendNowPlaying(
        ApnsTarget::registered($targetId, environment: ApnsEnvironment::Production),
        NowPlayingSession::end('session-1', timestamp: 1_800_000_000),
        headers: ['apns-priority' => 10],
    );
    expect($response->json('data.request_id'))->toBe('apple-request-id');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === $endpoint.'/targets/media-session'
        && $request->data() === ['type' => 'now_playing_update', 'identifier' => 'opaque-session-token']);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === $endpoint
        && json_decode($request->body(), true, flags: JSON_THROW_ON_ERROR) === [
            'recipients' => ['target_id' => $targetId, 'apns_environment' => 'production'],
            'apns' => [
                'headers' => ['apns-push-type' => 'nowplaying', 'apns-priority' => 10],
                'payload' => ['aps' => [
                    'event' => 'end',
                    'timestamp' => 1_800_000_000,
                    'attributes' => ['id' => 'session-1'],
                ]],
            ],
        ]);
});

it('registers a Wallet pass topic and sends an empty JSON object to the registered target', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');
    $endpoint = 'https://pushctl.example/api/v1/provider-notifications/apns';
    $targetId = '01JVTEST7QY5V4DPM8AB0W9K3H';

    Http::preventStrayRequests();
    Http::fake([
        $endpoint.'/targets/wallet-membership' => Http::response(['data' => ['id' => $targetId]], 201),
        $endpoint => Http::response(['data' => ['request_id' => 'wallet-refresh']]),
    ]);

    $client = app(Pushctl::class);
    $target = $client->registerApnsTarget(
        'wallet-membership',
        ApnsTargetType::WalletPass,
        'registered-wallet-token',
        walletPassTopic: 'pass.com.example.membership',
    );
    expect($target->json('data.id'))->toBe($targetId);

    $response = $client->sendWalletPass($targetId);
    expect($response->json('data.request_id'))->toBe('wallet-refresh');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === $endpoint.'/targets/wallet-membership'
        && $request->data() === [
            'type' => 'wallet_pass',
            'identifier' => 'registered-wallet-token',
            'wallet_pass_topic' => 'pass.com.example.membership',
        ]);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === $endpoint
        && $request->body() === '{"recipients":{"target_id":"01JVTEST7QY5V4DPM8AB0W9K3H"},"apns":{"headers":{},"payload":{}}}');
});
