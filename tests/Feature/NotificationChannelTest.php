<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Pushctl\PushctlLaravel\Channels\PushctlChannel;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Pushctl;

beforeEach(function () {
    config()->set('pushctl.url', 'https://pushctl.example');
    config()->set('pushctl.token', 'secret-token');

    Http::preventStrayRequests();
    Http::fake(['pushctl.example/*' => Http::response(['data' => ['id' => 'notification-1', 'status' => 'queued']], 202)]);
});

function orderReadyNotification(string $channel = PushctlChannel::class): Notification
{
    return new class($channel) extends Notification
    {
        public function __construct(private readonly string $channel) {}

        /** @return list<string> */
        public function via(object $notifiable): array
        {
            return [$this->channel];
        }

        public function toPushctl(object $notifiable): PushctlMessage
        {
            return PushctlMessage::create('Order ready', 'Your order is ready for collection.')
                ->actionUrl('myapp://orders/8392')
                ->with('order_id', '8392')
                ->highPriority()
                ->idempotencyKey('order-8392-ready');
        }
    };
}

it('resolves the client as a singleton and merges the config', function () {
    expect(app(Pushctl::class))->toBe(app(Pushctl::class))
        ->and(config('pushctl.timeout'))->toBe(10);
});

it('sends Laravel notifications through Pushctl', function (string $channel) {
    NotificationFacade::route('pushctl', ['00015', 'user-2'])->notify(orderReadyNotification($channel));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pushctl.example/api/v1/notifications'
        && $request->hasHeader('Authorization', 'Bearer secret-token')
        && $request->hasHeader('Idempotency-Key', 'order-8392-ready')
        && $request->data() === [
            'recipients' => ['user_ids' => ['00015', 'user-2']],
            'notification' => [
                'title' => 'Order ready',
                'body' => 'Your order is ready for collection.',
                'image_url' => null,
                'action_url' => 'myapp://orders/8392',
            ],
            'data' => ['order_id' => '8392'],
            'options' => ['priority' => 'high'],
        ]);
})->with([
    'channel class' => [PushctlChannel::class],
    'channel name' => ['pushctl'],
]);

it('accepts integer, stringable, and collection routes', function (mixed $route, array $userIds) {
    NotificationFacade::route('pushctl', $route)->notify(orderReadyNotification());

    Http::assertSent(fn (Request $request): bool => $request['recipients']['user_ids'] === $userIds);
})->with([
    'integer' => [42, ['42']],
    'stringable' => [str('user-1'), ['user-1']],
    'collection with duplicates and blanks' => [collect([1, '1', '', 'user-2']), ['1', 'user-2']],
]);

it('skips the send when the notifiable has no Pushctl route', function (mixed $route) {
    app(PushctlChannel::class)->send((new AnonymousNotifiable)->route('pushctl', $route), orderReadyNotification());

    Http::assertNothingSent();
})->with([
    'null' => [null],
    'empty string' => [''],
    'empty array' => [[]],
    'empty collection' => [collect()],
]);

it('rejects routes that are not external user IDs', function () {
    app(PushctlChannel::class)->send((new AnonymousNotifiable)->route('pushctl', [['id' => 1]]), orderReadyNotification());
})->throws(InvalidArgumentException::class, 'Pushctl recipients must be external user IDs.');

it('requires notifications to build a Pushctl message', function (Notification $notification, string $error) {
    expect(fn (): mixed => app(PushctlChannel::class)->send((new AnonymousNotifiable)->route('pushctl', 'user-1'), $notification))
        ->toThrow(LogicException::class, $error);
})->with([
    'missing method' => [fn (): Notification => new class extends Notification {}, 'must define a toPushctl method'],
    'wrong return type' => [fn (): Notification => new class extends Notification
    {
        public function toPushctl(object $notifiable): string
        {
            return 'Hello';
        }
    }, 'must return a PushctlMessage'],
]);
