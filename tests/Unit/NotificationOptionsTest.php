<?php

declare(strict_types=1);

use Pushctl\PushctlLaravel\Messages\AndroidButtonOptions;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\ButtonInput;
use Pushctl\PushctlLaravel\Messages\IosAlert;
use Pushctl\PushctlLaravel\Messages\IosAttachment;
use Pushctl\PushctlLaravel\Messages\IosCriticalSound;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\LiveActivity;
use Pushctl\PushctlLaravel\Messages\NotificationButton;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\NowPlayingSession;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

it('serializes typed platform options, localized messages, and notification buttons without losing zero and false', function () {
    $message = PushctlMessage::create()
        ->platforms(NotificationPlatform::Android, NotificationPlatform::Ios)
        ->localization(title: ['en' => 'Order ready', 'nl' => 'Bestelling klaar'], defaultLocale: 'en')
        ->background(false)
        ->buttons(new NotificationButton('view', 'View order', url: 'myapp://orders/1'))
        ->androidOptions(new AndroidOptions(
            titleLocKey: 'order_ready',
            titleLocArgs: ['1'],
            channelId: 'orders',
            notificationCount: 0,
            sticky: false,
        ))
        ->iosOptions(new IosOptions(
            alert: new IosAlert(subtitle: 'Collect before 18:00', bodyLocKey: 'ORDER_READY', bodyLocArgs: ['1']),
            badge: 0,
            sound: new IosCriticalSound(name: 'default', volume: 0),
            mutableContent: false,
            relevanceScore: 0,
            attachments: [new IosAttachment('https://example.com/order.png', id: 'order')],
            buttons: [new NotificationButton('reply', 'Reply', behavior: 'background', input: new ButtonInput('Write a reply', 'Send'))],
        ));

    expect($message->toArray(['user-1'])['options'])->toBe([
        'platforms' => ['android', 'ios'],
        'localization' => ['title' => ['en' => 'Order ready', 'nl' => 'Bestelling klaar'], 'default_locale' => 'en'],
        'background' => false,
        'buttons' => [['id' => 'view', 'text' => 'View order', 'url' => 'myapp://orders/1']],
        'android' => [
            'title_loc_key' => 'order_ready',
            'title_loc_args' => ['1'],
            'channel_id' => 'orders',
            'sticky' => false,
            'notification_count' => 0,
        ],
        'ios' => [
            'aps' => [
                'alert' => ['subtitle' => 'Collect before 18:00', 'loc-key' => 'ORDER_READY', 'loc-args' => ['1']],
                'badge' => 0,
                'sound' => ['critical' => 1, 'name' => 'default', 'volume' => 0.0],
                'mutable-content' => 0,
                'relevance-score' => 0.0,
            ],
            'attachments' => [['url' => 'https://example.com/order.png', 'id' => 'order']],
            'buttons' => [[
                'id' => 'reply',
                'text' => 'Reply',
                'behavior' => 'background',
                'input' => ['placeholder' => 'Write a reply', 'button_text' => 'Send'],
            ]],
        ],
    ]);
});

it('keeps explicit provider payloads separate from legacy platform overrides', function () {
    $backgroundSync = new stdClass;
    $message = PushctlMessage::create()
        ->android(['ttl' => '10s'])
        ->ios(['aps' => ['thread-id' => 'orders']])
        ->fcm(['android_v2' => ['background_sync' => $backgroundSync]])
        ->apns(headers: ['apns-expiration' => '0'], payload: ['aps' => ['badge' => 0]]);

    expect($message->toArray(['user-1'])['options'])->toBe([
        'platform_overrides' => ['android' => ['ttl' => '10s'], 'ios' => ['aps' => ['thread-id' => 'orders']]],
        'fcm' => ['android_v2' => ['background_sync' => $backgroundSync]],
        'apns' => ['headers' => ['apns-expiration' => '0'], 'payload' => ['aps' => ['badge' => 0]]],
    ]);
});

it('serializes Android native styles and semantic text for the receiving app', function () {
    $style = [
        'type' => 'metric',
        'critical_metric' => -1,
        'metrics' => [['label' => 'Distance', 'value_type' => 'decimal', 'value' => 0.25, 'unit' => 'km', 'semantic_style' => 'info']],
    ];
    $semanticText = [['text' => 'Distance '], ['text' => '0.25 km', 'semantic_style' => 'info']];
    $message = PushctlMessage::create()->androidOptions(new AndroidOptions(style: $style, semanticText: $semanticText));

    expect($message->toArray(['user-1'])['options']['android'])->toBe(['style' => $style, 'semantic_text' => $semanticText]);
});

it('encodes reply fields with system defaults as an object', function () {
    $button = new NotificationButton('reply', 'Reply', input: new ButtonInput);

    expect(json_encode($button->toArray(), JSON_THROW_ON_ERROR))->toBe('{"id":"reply","text":"Reply","input":{}}');
});

it('preserves Android action hints and choice-only input on the wire', function () {
    $button = new NotificationButton(
        'reply',
        'Reply',
        icon: 'ic_reply',
        input: new ButtonInput(choices: ['Yes', 'No'], allowFreeFormInput: false, editChoicesBeforeSending: 'disabled'),
        android: new AndroidButtonOptions(
            semanticAction: 'reply',
            allowGeneratedReplies: false,
            contextual: true,
            emphasisHint: 'primary',
            styleHint: 'icon_and_text',
        ),
    );

    expect($button->toArray())->toBe([
        'id' => 'reply',
        'text' => 'Reply',
        'icon' => 'ic_reply',
        'input' => ['choices' => ['Yes', 'No'], 'allow_free_form_input' => false, 'edit_choices_before_sending' => 'disabled'],
        'android' => [
            'semantic_action' => 'reply',
            'allow_generated_replies' => false,
            'contextual' => true,
            'emphasis_hint' => 'primary',
            'style_hint' => 'icon_and_text',
        ],
    ]);
});

it('preserves iOS attachment thumbnail options including explicit false and zero', function () {
    $attachment = new IosAttachment(
        'https://example.com/preview.mp4',
        thumbnailHidden: false,
        thumbnailTime: 0,
        thumbnailClippingRect: ['x' => 0, 'y' => 0.5, 'width' => 1, 'height' => 0.5],
    );

    expect($attachment->toArray())->toBe([
        'url' => 'https://example.com/preview.mp4',
        'thumbnail_hidden' => false,
        'thumbnail_time' => 0.0,
        'thumbnail_clipping_rect' => ['x' => 0, 'y' => 0.5, 'width' => 1, 'height' => 0.5],
    ]);
});

it('builds Live Activity starts with native localized alerts and a channel subscription', function () {
    $activity = LiveActivity::start(
        attributesType: 'OrderAttributes',
        attributes: ['orderId' => '123'],
        contentState: ['ready' => false],
        alert: ['title' => ['loc-key' => 'ORDER_TITLE', 'loc-args' => ['123']]],
        timestamp: 1_800_000_000,
        relevanceScore: 0,
        inputPushChannel: 'a/b+c==',
    );

    expect(json_decode(json_encode($activity->toArray(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR))->toBe(['aps' => [
        'timestamp' => 1_800_000_000,
        'event' => 'start',
        'content-state' => ['ready' => false],
        'alert' => ['title' => ['loc-key' => 'ORDER_TITLE', 'loc-args' => ['123']]],
        'relevance-score' => 0,
        'attributes-type' => 'OrderAttributes',
        'attributes' => ['orderId' => '123'],
        'input-push-channel' => 'a/b+c==',
    ]]);
});

it('builds Live Activity endings and rejects conflicting start options', function () {
    $activity = LiveActivity::end(['ready' => true], timestamp: 1_800_000_000, dismissalDate: 0);

    expect(json_decode(json_encode($activity->toArray(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR))->toBe(['aps' => [
        'timestamp' => 1_800_000_000,
        'event' => 'end',
        'content-state' => ['ready' => true],
        'dismissal-date' => 0,
    ]]);

    expect(fn (): LiveActivity => LiveActivity::start('OrderAttributes', [], [], ['title' => 'Order'], inputPushToken: true, inputPushChannel: 'a/b+c=='))
        ->toThrow(InvalidArgumentException::class);
});

it('preserves app-defined Now Playing attributes for starts and updates', function () {
    $attributes = ['id' => 'session-1', 'track' => ['title' => 'Overture'], 'isPlaying' => false];

    expect(NowPlayingSession::start($attributes, timestamp: 1_800_000_000)->toArray())->toBe(['aps' => [
        'event' => 'start',
        'timestamp' => 1_800_000_000,
        'attributes' => $attributes,
    ]])->and(NowPlayingSession::update($attributes, timestamp: 1_800_000_010)->toArray())->toBe(['aps' => [
        'event' => 'update',
        'timestamp' => 1_800_000_010,
        'attributes' => $attributes,
    ]]);
});

it('requires a string session ID for a Now Playing payload', function () {
    expect(fn (): NowPlayingSession => NowPlayingSession::start(['track' => 'Overture']))
        ->toThrow(InvalidArgumentException::class, 'Now Playing attributes require a session ID.');
});
