<?php

declare(strict_types=1);

use Pushctl\PushctlLaravel\Enums\IosInterruptionLevel;
use Pushctl\PushctlLaravel\Messages\Android\Metric;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\Button;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

it('applies cross-platform helpers to both platforms', function () {
    $message = PushctlMessage::create('Order ready')
        ->subtitle('Collect before 18:00')
        ->group('orders')
        ->sound('default')
        ->clearBadge()
        ->androidChannelId('orders')
        ->iosCategory('ORDER_READY');

    expect($message)->toMatchRequest('{
        "notification": {"title": "Order ready"},
        "options": {
            "android": {"subtitle": "Collect before 18:00", "group": "orders"},
            "ios": {"aps": {"alert": {"subtitle": "Collect before 18:00"}, "thread-id": "orders"}},
            "sound": "default", "badge": 0, "android_channel_id": "orders", "ios_category": "ORDER_READY"
        }
    }');
});

it('merges repeated platform configuration instead of replacing it', function () {
    $message = PushctlMessage::create()
        ->android(fn (AndroidOptions $android): AndroidOptions => $android->channel('orders')->button(Button::make('a', 'A')))
        ->android(AndroidOptions::make()->tag('order-1')->buttons(Button::make('b', 'B')))
        ->android(['color' => '#035A4A'])
        ->ios(IosOptions::make()->threadId('orders'))
        ->ios(['aps' => ['category' => 'ORDER_READY']]);

    expect($message)->toMatchRequest('{
        "options": {
            "android": {"channel_id": "orders", "tag": "order-1", "color": "#035A4A", "buttons": [{"id": "b", "text": "B"}]},
            "ios": {"aps": {"thread-id": "orders", "category": "ORDER_READY"}}
        }
    }');
});

it('keeps data values and merges localization', function () {
    $message = PushctlMessage::create()
        ->data(['order_id' => 1, 'level' => IosInterruptionLevel::Active])
        ->with('source', 'checkout')
        ->localization(title: ['en' => 'Order ready'], defaultLocale: 'en')
        ->translate('nl', body: 'Haal je bestelling op.');

    expect($message)->toMatchRequest('{
        "data": {"order_id": 1, "level": "active", "source": "checkout"},
        "options": {"localization": {"title": {"en": "Order ready"}, "body": {"nl": "Haal je bestelling op."}, "default_locale": "en"}}
    }');
});

it('sets and removes any option with dot notation', function () {
    $message = PushctlMessage::create()
        ->option('android.future_option', true)
        ->option('ios.aps.future-key', 'value')
        ->option('ios.aps.future-key', null)
        ->platformOverrides(android: ['notification' => ['color' => '#ff0000']], ios: ['aps' => ['thread-id' => 'orders']]);

    expect($message)->toMatchRequest('{
        "options": {
            "android": {"future_option": true},
            "platform_overrides": {"android": {"notification": {"color": "#ff0000"}}, "ios": {"aps": {"thread-id": "orders"}}}
        }
    }');
});

it('removes cleared fields and their empty parents', function () {
    $message = PushctlMessage::create()
        ->ios(fn (IosOptions $ios): IosOptions => $ios->subtitle('Soon')->subtitle(null))
        ->android(fn (AndroidOptions $android): AndroidOptions => $android->tag('order')->tag(null));

    expect($message->toArray()['options'])->toBe([]);
});

it('turns a plain iOS alert into a dictionary when alert fields are added', function () {
    $ios = IosOptions::make()->alert('Your order is ready.')->title('Order ready');

    expect($ios->toArray())->toBe(['aps' => ['alert' => ['body' => 'Your order is ready.', 'title' => 'Order ready']]]);
});

it('appends buttons and replaces them as a whole', function () {
    $message = PushctlMessage::create()
        ->button(Button::open('view', 'View'))
        ->buttons(Button::background('done', 'Done'), Button::reply('reply', 'Reply'));

    expect(json_encode($message->toArray()['options'], JSON_THROW_ON_ERROR))
        ->toBe('{"buttons":[{"id":"done","text":"Done","behavior":"background"},{"id":"reply","text":"Reply","behavior":"background","input":{}}]}');
});

it('builds silent messages', function () {
    expect(PushctlMessage::silent(['sync' => true]))->toMatchRequest('{"data": {"sync": true}, "options": {"background": true}}');
});

it('is conditionable and macroable', function () {
    PushctlMessage::macro('orderReady', fn (int $orderId): PushctlMessage => $this->title('Order ready')->with('order_id', $orderId));

    $message = PushctlMessage::create()
        ->orderReady(8392)
        ->when(true, fn (PushctlMessage $message): PushctlMessage => $message->highPriority())
        ->unless(true, fn (PushctlMessage $message): PushctlMessage => $message->onlyIos());

    expect($message)->toMatchRequest('{"notification": {"title": "Order ready"}, "data": {"order_id": 8392}, "options": {"priority": "high"}}');
});

it('keeps the idempotency key out of the request body', function () {
    $message = PushctlMessage::create('Hello')->idempotencyKey('hello-1');

    expect($message->getIdempotencyKey())->toBe('hello-1')
        ->and($message->toArray())->not->toHaveKey('idempotency_key');
});

it('rejects invalid values', function (Closure $callback, string $error) {
    expect($callback)->toThrow(InvalidArgumentException::class, $error);
})->with([
    'negative ttl' => [fn (): PushctlMessage => PushctlMessage::create()->ttl(-1), 'Pushctl TTL'],
    'oversized ttl' => [fn (): PushctlMessage => PushctlMessage::create()->ttl(2_419_201), 'Pushctl TTL'],
    'negative badge' => [fn (): PushctlMessage => PushctlMessage::create()->badge(-1), 'Pushctl badge'],
    'negative iOS badge' => [fn (): IosOptions => IosOptions::make()->badge(-1), 'Pushctl badge'],
    'long collapse ID' => [fn (): PushctlMessage => PushctlMessage::create()->collapseId(str_repeat('a', 65)), 'collapse IDs'],
    'long idempotency key' => [fn (): PushctlMessage => PushctlMessage::create()->idempotencyKey(str_repeat('a', 256)), 'idempotency keys'],
    'no platforms' => [fn (): PushctlMessage => PushctlMessage::create()->platforms(), 'At least one Pushctl platform'],
    'five buttons' => [fn (): PushctlMessage => PushctlMessage::create()->buttons(...array_map(fn (int $i): Button => Button::make("b{$i}", 'B'), range(1, 5))), 'at most 4 buttons'],
    'blank button' => [fn (): Button => Button::make(' ', 'Text'), 'require an ID and text'],
    'relevance score' => [fn (): IosOptions => IosOptions::make()->relevanceScore(1.5), 'relevance score'],
    'critical volume' => [fn (): IosOptions => IosOptions::make()->criticalSound(volume: 2), 'critical sound volume'],
    'notification count' => [fn (): AndroidOptions => AndroidOptions::make()->notificationCount(-1), 'notification count'],
    'negative progress' => [fn (): AndroidOptions => AndroidOptions::make()->progress(-1), 'progress values'],
    'bubble without shortcut' => [fn (): AndroidOptions => AndroidOptions::make()->bubble(), 'conversation shortcut'],
    'fraction digits' => [fn (): Metric => Metric::decimal('Distance', 1.5, maxFractionDigits: 7), 'fraction digits'],
]);
