<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pushctl\PushctlLaravel\Pushctl;

it('manages FCM topic subscriptions by the Pushctl installation ID', function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');
    $url = 'https://pushctl.example/api/v1/provider-notifications/fcm/installations/android-installation/topic-subscriptions';
    Http::preventStrayRequests();
    Http::fake([$url.'*' => Http::response(['data' => []])]);

    $client = app(Pushctl::class);
    $client->listFcmTopicSubscriptions('android-installation', pageSize: 1, pageToken: 'opaque/+%=');
    $client->getFcmTopicSubscription('android-installation', 'weather%today');
    $client->subscribeToFcmTopic('android-installation', 'weather%today');
    $client->updateFcmTopicSubscription('android-installation', 'weather%today', allowMissing: true);
    $client->unsubscribeFromFcmTopic('android-installation', 'weather%today', allowMissing: false);

    $expectedRequests = [
        fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === $url.'?page_size=1&page_token=opaque%2F%2B%25%3D'
            && $request->hasHeader('Authorization', 'Bearer secret-token'),
        fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === $url.'?topic=weather%25today',
        fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === $url && $request->data() === ['topic' => 'weather%today'],
        fn (Request $request): bool => $request->method() === 'PATCH'
            && $request->url() === $url && $request->data() === ['topic' => 'weather%today', 'allow_missing' => true],
        fn (Request $request): bool => $request->method() === 'DELETE'
            && $request->url() === $url.'?topic=weather%25today&allow_missing=false',
    ];

    Http::assertSentCount(count($expectedRequests));

    foreach ($expectedRequests as $expectedRequest) {
        Http::assertSent($expectedRequest);
    }
});
