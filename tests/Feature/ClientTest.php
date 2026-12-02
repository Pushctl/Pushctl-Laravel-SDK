<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Pushctl\PushctlLaravel\Facades\Pushctl;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

beforeEach(function () {
    config()->set('pushctl.url', 'https://pushctl.example/');
    config()->set('pushctl.token', 'secret-token');

    Http::preventStrayRequests();
});

it('sends a tracked notification through the facade', function () {
    Http::fake(['pushctl.example/*' => Http::response(['data' => ['id' => 'notification-1']], 202)]);

    $response = Pushctl::send(
        PushctlMessage::create()->onlyIos()->ios(fn (IosOptions $ios): IosOptions => $ios->clearBadge())->idempotencyKey('clear-ios-badge'),
        ['user-1', 2],
    );

    expect($response->accepted())->toBeTrue()
        ->and($response->json('data.id'))->toBe('notification-1');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/notifications'
        && $request->hasHeader('Idempotency-Key', 'clear-ios-badge')
        && $request->hasHeader('Accept', 'application/json')
        && $request['recipients'] === ['user_ids' => ['user-1', '2']]
        && $request['options'] === ['platforms' => ['ios'], 'ios' => ['aps' => ['badge' => 0]]]);
});

it('omits the idempotency header when no key is set', function () {
    Http::fake(['pushctl.example/*' => Http::response(status: 202)]);

    Pushctl::send(PushctlMessage::create('Hello'), 'user-1');

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Idempotency-Key'));
});

it('throws for unsuccessful responses', function () {
    Http::fake(['pushctl.example/*' => Http::response(['message' => 'Invalid'], 422)]);

    Pushctl::send(PushctlMessage::create('Hello'), 'user-1');
})->throws(RequestException::class);

it('requires at least one recipient', function () {
    Http::fake();

    Pushctl::send(PushctlMessage::create('Hello'), ['', null]);
})->throws(InvalidArgumentException::class, 'At least one Pushctl recipient is required.');

it('requires a configured token', function () {
    config()->set('pushctl.token', null);

    Pushctl::send(PushctlMessage::create('Hello'), 'user-1');
})->throws(LogicException::class, 'Set PUSHCTL_TOKEN');
