<?php

declare(strict_types=1);

use Pushctl\PushctlLaravel\Messages\AndroidActionEmphasisHint;
use Pushctl\PushctlLaravel\Messages\AndroidActionStyleHint;
use Pushctl\PushctlLaravel\Messages\AndroidBadgeIconType;
use Pushctl\PushctlLaravel\Messages\AndroidButtonOptions;
use Pushctl\PushctlLaravel\Messages\AndroidCriticalMetric;
use Pushctl\PushctlLaravel\Messages\AndroidGroupAlertBehavior;
use Pushctl\PushctlLaravel\Messages\AndroidLiveUpdateEvent;
use Pushctl\PushctlLaravel\Messages\AndroidMetricFormat;
use Pushctl\PushctlLaravel\Messages\AndroidMetricValueType;
use Pushctl\PushctlLaravel\Messages\AndroidNotificationCategory;
use Pushctl\PushctlLaravel\Messages\AndroidNotificationPriority;
use Pushctl\PushctlLaravel\Messages\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Messages\AndroidNotificationVisibility;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\AndroidSemanticAction;
use Pushctl\PushctlLaravel\Messages\AndroidSemanticStyle;
use Pushctl\PushctlLaravel\Messages\ApnsPriority;
use Pushctl\PushctlLaravel\Messages\ApnsPushType;
use Pushctl\PushctlLaravel\Messages\ButtonInput;
use Pushctl\PushctlLaravel\Messages\EditChoicesBeforeSending;
use Pushctl\PushctlLaravel\Messages\FcmNotificationProxy;
use Pushctl\PushctlLaravel\Messages\FcmPriority;
use Pushctl\PushctlLaravel\Messages\IosAlert;
use Pushctl\PushctlLaravel\Messages\IosAttachment;
use Pushctl\PushctlLaravel\Messages\IosCriticalSound;
use Pushctl\PushctlLaravel\Messages\IosInterruptionLevel;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\NotificationButton;
use Pushctl\PushctlLaravel\Messages\NotificationButtonBehavior;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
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
            notificationPriority: AndroidNotificationPriority::High,
            visibility: AndroidNotificationVisibility::Private,
            groupAlertBehavior: AndroidGroupAlertBehavior::Summary,
            category: AndroidNotificationCategory::Message,
            badgeIconType: AndroidBadgeIconType::Small,
            sticky: false,
        ))
        ->iosOptions(new IosOptions(
            alert: new IosAlert(subtitle: 'Collect before 18:00', bodyLocKey: 'ORDER_READY', bodyLocArgs: ['1']),
            badge: 0,
            sound: new IosCriticalSound(name: 'default', volume: 0),
            mutableContent: false,
            relevanceScore: 0,
            interruptionLevel: IosInterruptionLevel::TimeSensitive,
            headers: ['apns-priority' => ApnsPriority::Normal, 'apns-push-type' => ApnsPushType::Alert],
            attachments: [new IosAttachment('https://example.com/order.png', id: 'order')],
            buttons: [new NotificationButton('reply', 'Reply', behavior: NotificationButtonBehavior::Background, input: new ButtonInput('Write a reply', 'Send'))],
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
            'notification_priority' => 'PRIORITY_HIGH',
            'visibility' => 'PRIVATE',
            'notification_count' => 0,
            'group_alert_behavior' => 'summary',
            'category' => 'msg',
            'badge_icon_type' => 'small',
        ],
        'ios' => [
            'aps' => [
                'alert' => ['subtitle' => 'Collect before 18:00', 'loc-key' => 'ORDER_READY', 'loc-args' => ['1']],
                'badge' => 0,
                'sound' => ['critical' => 1, 'name' => 'default', 'volume' => 0.0],
                'mutable-content' => 0,
                'interruption-level' => 'time-sensitive',
                'relevance-score' => 0.0,
            ],
            'headers' => ['apns-priority' => 5, 'apns-push-type' => 'alert'],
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
    $message = PushctlMessage::create()->androidOptions(new AndroidOptions(
        style: [
            'type' => AndroidNotificationStyle::Metric,
            'critical_metric' => AndroidCriticalMetric::Disabled,
            'metrics' => [
                ['label' => 'Distance', 'value_type' => AndroidMetricValueType::Decimal, 'value' => 0.25, 'unit' => 'km', 'semantic_style' => AndroidSemanticStyle::Info],
                ['label' => 'Arrival date', 'value_type' => AndroidMetricValueType::Date, 'value' => '2026-12-01', 'format' => AndroidMetricFormat::ShortDate],
            ],
        ],
        liveUpdate: ['event' => AndroidLiveUpdateEvent::Update],
        semanticText: [['text' => 'Distance '], ['text' => '0.25 km', 'semantic_style' => AndroidSemanticStyle::Info]],
    ));

    expect($message->toArray(['user-1'])['options']['android'])->toBe([
        'style' => [
            'type' => 'metric',
            'critical_metric' => -1,
            'metrics' => [
                ['label' => 'Distance', 'value_type' => 'decimal', 'value' => 0.25, 'unit' => 'km', 'semantic_style' => 'info'],
                ['label' => 'Arrival date', 'value_type' => 'date', 'value' => '2026-12-01', 'format' => 'short_date'],
            ],
        ],
        'live_update' => ['event' => 'update'],
        'semantic_text' => [['text' => 'Distance '], ['text' => '0.25 km', 'semantic_style' => 'info']],
    ]);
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
        input: new ButtonInput(choices: ['Yes', 'No'], allowFreeFormInput: false, editChoicesBeforeSending: EditChoicesBeforeSending::Disabled),
        android: new AndroidButtonOptions(
            semanticAction: AndroidSemanticAction::Reply,
            allowGeneratedReplies: false,
            contextual: true,
            emphasisHint: AndroidActionEmphasisHint::Primary,
            styleHint: AndroidActionStyleHint::IconAndText,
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

it('encodes native provider enums with the right wire scalar and preserves nested JSON objects', function () {
    $message = PushctlMessage::create()
        ->fcm([
            'android' => ['priority' => FcmPriority::High, 'notification' => ['proxy' => FcmNotificationProxy::Deny]],
            'apns' => (object) [
                'headers' => (object) ['apns-priority' => ApnsPriority::Normal, 'apns-push-type' => ApnsPushType::Background],
            ],
        ])
        ->apns(headers: ['apns-priority' => ApnsPriority::Normal], payload: ['aps' => ['interruption-level' => IosInterruptionLevel::Passive]]);
    $options = $message->toArray(['user-1'])['options'];

    expect($options['fcm']['android'])->toBe(['priority' => 'HIGH', 'notification' => ['proxy' => 'DENY']])
        ->and(json_encode($options['fcm']['apns'], JSON_THROW_ON_ERROR))->toBe('{"headers":{"apns-priority":"5","apns-push-type":"background"}}')
        ->and($options['apns'])->toBe(['headers' => ['apns-priority' => 5], 'payload' => ['aps' => ['interruption-level' => 'passive']]]);
});
