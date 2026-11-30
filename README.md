<div align="center">
    <h1>Pushctl Laravel Sdk</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/pushctl/pushctl-laravel"><img src="https://img.shields.io/packagist/v/pushctl/pushctl-laravel.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/pushctl/pushctl-laravel"><img src="https://img.shields.io/packagist/php-v/pushctl/pushctl-laravel.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/pushctl/pushctl-laravel"><img src="https://badge.laravel.cloud/badge/pushctl/pushctl-laravel?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/Pushctl/Pushctl-Laravel-SDK/actions"><img alt="GitHub Workflow Status (master)" src="https://img.shields.io/github/actions/workflow/status/Pushctl/Pushctl-Laravel-SDK/tests.yml?branch=master&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/pushctl/pushctl-laravel"><img src="https://img.shields.io/packagist/dt/pushctl/pushctl-laravel.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Push notifications for developers

## Installation

You can install the package via Composer:

```bash
composer require pushctl/pushctl-laravel
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="pushctl"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="pushctl-config"
```

## Usage

Configure the Pushctl API URL and an application token with the
`notifications:send` ability:

```dotenv
PUSHCTL_TOKEN=your-application-token
```

Add the Pushctl channel to a Laravel notification and return a fluent message
from `toPushctl`:

```php
use Pushctl\PushctlLaravel\Channels\PushctlChannel;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Illuminate\Notifications\Notification;

final class OrderReady extends Notification
{
    public function __construct(private readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return [PushctlChannel::class];
    }

    public function toPushctl(object $notifiable): PushctlMessage
    {
        return PushctlMessage::create('Order ready', 'Your order is ready for collection.')
            ->actionUrl("myapp://orders/{$this->order->id}")
            ->with('order_id', $this->order->id)
            ->ttl(3600)
            ->priority('high')
            ->collapseId("order-{$this->order->id}");
    }
}
```

Route a notifiable model to its external Pushctl user ID. An array may be
returned when one notification should target multiple external users.

```php
use Illuminate\Notifications\Notification;

public function routeNotificationForPushctl(Notification $notification): string|array
{
    return $this->pushctl_user_id;
}
```

Pushctl supports visible and data-only messages. The builder also provides
`imageUrl`, `data`, `sound`, `badge`, `androidChannelId`, `iosCategory`, `ios`,
`android`, and `idempotencyKey` methods.

Messages can also be sent directly:

```php
use Pushctl\PushctlLaravel\Pushctl;

app(Pushctl::class)->send(
    PushctlMessage::create('Hello')->with('context', 'welcome'),
    ['external-user-1', 'external-user-2'],
);
```

### Platform options and buttons

Use `androidOptions` and `iosOptions` for settings that apply to a specific platform. The same message builder works in `toPushctl` and with the direct client.

```php
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosAlert;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\NotificationButton;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

$message = PushctlMessage::create('Order ready', 'Your order is ready for collection.')
    ->actionUrl('myapp://orders/8392')
    ->localization(title: ['en' => 'Order ready', 'nl' => 'Bestelling klaar'], defaultLocale: 'en')
    ->androidOptions(new AndroidOptions(channelId: 'orders', tag: 'order-8392'))
    ->iosOptions(new IosOptions(
        alert: new IosAlert(subtitle: 'Collect at the front desk'),
        category: 'ORDER_READY',
        threadId: 'order-8392',
    ))
    ->buttons(new NotificationButton('view_order', 'View order', url: 'myapp://orders/8392'));
```

- Android options cover app resources and localization, notification channels, replacement, visibility, groups, sounds, vibration, lights, styles, and progress. The receiving app controls native features that depend on local resources and settings.
- For a receiving app with the opt-in Android adapter, use `AndroidOptions(style: ['type' => 'metric', 'metrics' => [...]], semanticText: [...])` for Android 17 metrics and semantic text, or use `type: progress` with `points` and `segments` for Android 16 progress templates. Include title and body content for older receivers.
- iOS options cover the APNs alert, badge, sound, category, thread, interruption level, relevance score, Focus filter, and attachments. Use `IosAttachment` to configure optional thumbnail visibility, timing, and clipping. Use `IosCriticalSound` when the receiving app supports Critical Alerts. A badge of `0` clears the badge.
- `buttons` applies the same button definitions to both platforms. Set `buttons` on `AndroidOptions` or `IosOptions` to override that list for one platform. The receiving app handles the action ID. Set `input` to a `ButtonInput` for inline replies and use `behavior: 'background'` for native background actions. iOS action categories and rich media require the corresponding receiving SDK setup.
- For Android buttons, use `android: new AndroidButtonOptions(semanticAction: 'reply', allowGeneratedReplies: false)` to customize the action. Use `new ButtonInput(choices: ['On my way', 'Running late'], allowFreeFormInput: false)` to offer preset replies only. Apps with the optional Android 17 native styles adapter can also use `emphasisHint` and `styleHint`.
- Use `platforms(NotificationPlatform::Ios)` or `platforms(NotificationPlatform::Android)` to restrict a send. Use `background()` for data updates intended for a receiving app with background handling configured.

Use `fcm` for FCM HTTP v1 message fields and `apns` for a native APNs body and headers. Fields such as FCM notification delegation apply only when FCM handles presentation. The existing `android` and `ios` methods still use the original platform override format.

```php
$message = PushctlMessage::create()
    ->platforms(NotificationPlatform::Ios)
    ->apns(headers: ['apns-priority' => 5], payload: ['aps' => ['badge' => 0]]);
```

To route a tracked iOS send through Firebase, select `IosTransport::Fcm` and put the optional Apple-specific Firebase fields in `fcm.apns`. Configure Firebase for the iOS app in Pushctl and register the receiving installation with the native iOS SDK first. Direct APNs is the default.

```php
use Pushctl\PushctlLaravel\Messages\IosTransport;

$message = PushctlMessage::create('Order ready')
    ->platforms(NotificationPlatform::Ios)
    ->iosTransport(IosTransport::Fcm)
    ->fcm(['apns' => ['fcm_options' => ['analytics_label' => 'ios_orders']]]);
```

### Direct provider sends

Use `sendFcm` with `FcmTarget::topic()`, `FcmTarget::condition()`, or `FcmTarget::installation()`. The installation is a Pushctl installation ID. For a topic or condition, pass `fcmPlatform: NotificationPlatform::Ios` to use the configured iOS Firebase project. Supply FCM fields in the message and pass the target separately. Use `validateOnly: true` to ask FCM to validate without sending.

```php
use Pushctl\PushctlLaravel\Messages\FcmTarget;
use Pushctl\PushctlLaravel\Pushctl;

$response = app(Pushctl::class)->sendFcm(
    FcmTarget::topic('orders'),
    ['notification' => ['title' => 'Order ready']],
    validateOnly: true,
);
```

Manage topic membership for an active Android or Firebase-enabled iOS installation with its Pushctl installation ID and a server token with `notifications:send`. Use `subscribeToFcmTopic` to create a subscription and `unsubscribeFromFcmTopic` to remove it. Use `getFcmTopicSubscription` for one membership and `listFcmTopicSubscriptions` for a page. Pass the returned `data.next_page_token` as `pageToken` for the next page. To ensure a subscription exists when retrying, use `updateFcmTopicSubscription($installationId, $topic, allowMissing: true)`. The Firebase service account needs permissions for the matching [FCM topic subscription operation](https://firebase.google.com/docs/reference/fcm/fcmtopics/rest/v1/projects.registrations.topicSubscriptions).

Use `sendApns` with `ApnsTarget::installation()` to send a native APNs alert or background update to a registered iOS installation. Supply the Pushctl installation ID. Pushctl uses the installation's APNs token and the application's configured APNs environment.

```php
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Pushctl;

$response = app(Pushctl::class)->sendApns(
    ApnsTarget::installation($iosInstallationId),
    payload: [
        'aps' => [
            'alert' => ['title' => 'Order ready', 'body' => 'Show your order number at the counter.'],
            'category' => 'ORDER_READY',
        ],
        'order_id' => '123',
    ],
    headers: ['apns-priority' => 10],
);
```

If the receiving app registers a matching `UNNotificationCategory`, the optional `aps.category` displays the actions for that category. [Apple remote notification payload](https://developer.apple.com/documentation/usernotifications/generating-a-remote-notification)

For specialized Apple pushes, use `ApnsTarget::registered()` with a Pushctl target ID or `ApnsTarget::channel()` with an APNs Live Activity broadcast channel ID. Use the APNs payload and headers for the selected target type.

```php
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Pushctl;

$response = app(Pushctl::class)->sendApns(
    ApnsTarget::registered($activityTargetId),
    payload: ['aps' => [
        'event' => 'update',
        'timestamp' => time(),
        'content-state' => ['ready' => true],
    ]],
    headers: ['apns-priority' => 5],
);
```

Direct sends return the provider acceptance or validation response. Use the regular `send` method for queued notifications and Pushctl per-installation tracking by external user ID.

Use `registerApnsTarget($targetId, ApnsTargetType::Mdm, $identifier)` when your server obtains a token directly, such as through MDM enrollment. Reuse the same `$targetId` to rotate a token and save the returned `data.id` for `ApnsTarget::registered()`. Use `listApnsTargets` and `deleteApnsTarget` to manage these registrations. Use `listInstallationApnsTargets` with `installations:read` to look up targets registered by the iOS SDK.

### Live Activities

Use `LiveActivity::start`, `LiveActivity::update`, or `LiveActivity::end` to build an ActivityKit payload. Start sends require the registered push-to-start target. Updates and endings can use a registered activity target or an Apple broadcast channel. Activity attributes and content state must match the types declared by the receiving iOS app.

```php
use Pushctl\PushctlLaravel\Messages\ApnsChannelStoragePolicy;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\LiveActivity;
use Pushctl\PushctlLaravel\Pushctl;

$pushctl = app(Pushctl::class);
$channel = $pushctl->createApnsChannel(ApnsChannelStoragePolicy::MostRecentMessage);
$channelId = $channel->json('data.channel_id');

// Send once the iOS app has subscribed the activity to this channel.
$pushctl->sendLiveActivity(
    ApnsTarget::channel($channelId),
    LiveActivity::update(['ready' => true]),
    headers: ['apns-priority' => 5, 'apns-expiration' => time() + 300],
);
```

Use `listApnsChannels`, `getApnsChannel`, and `deleteApnsChannel` to manage Apple channels. Channel creation and broadcast depend on the app’s APNs broadcast capability and OS support. [Apple ActivityKit push documentation](https://developer.apple.com/documentation/activitykit/starting-and-updating-live-activities-with-activitykit-push-notifications)

### Now Playing remote sessions

Use `sendNowPlaying` with `NowPlayingSession::start`, `update`, or `end` for an app with Apple's Remote Media Session Extension on iOS 27, iPadOS 27, or Mac Catalyst 27. Register the framework's push-to-start token as `ApnsTargetType::NowPlayingStart` and the session token as `ApnsTargetType::NowPlayingUpdate`. Use the update target for both updates and endings. Start and update attributes must match your app's session attributes type and include its string `id`. [Apple Now Playing remote sessions](https://developer.apple.com/documentation/nowplaying/publishing-remote-media-sessions)

```php
use Pushctl\PushctlLaravel\Messages\ApnsEnvironment;
use Pushctl\PushctlLaravel\Messages\ApnsTarget;
use Pushctl\PushctlLaravel\Messages\NowPlayingSession;
use Pushctl\PushctlLaravel\Pushctl;

app(Pushctl::class)->sendNowPlaying(
    ApnsTarget::registered($updateTargetId, environment: ApnsEnvironment::Production),
    NowPlayingSession::end('session-123'),
);
```

Set `ApnsEnvironment::Production` for a production Now Playing token when your Pushctl app defaults to the sandbox. Apple documents that iOS and iPadOS 27 currently provision production tokens for these sessions even with a development entitlement. [Apple iOS and iPadOS 27 release notes](https://developer.apple.com/documentation/ios-ipados-release-notes/ios-ipados-27-release-notes)

### Apple Wallet passes

Upload the matching Pass Type ID certificate and PEM private key in your Pushctl application settings. Register the push token that Wallet sends your pass web service as a server-managed target. Use a stable target key so you can rotate the token on the same registration. [Apple Wallet pass updates](https://developer.apple.com/documentation/walletpasses/adding-a-web-service-to-update-passes)

```php
use Pushctl\PushctlLaravel\Messages\ApnsTargetType;
use Pushctl\PushctlLaravel\Pushctl;

$pushctl = app(Pushctl::class);
$target = $pushctl->registerApnsTarget(
    $stableRegistrationKey,
    ApnsTargetType::WalletPass,
    $walletPushToken,
    walletPassTopic: 'pass.com.example.membership',
);

$pushctl->sendWalletPass($target->json('data.id'));
```

Pushctl sends an empty JSON object to production APNs using the pass certificate. Wallet uses your web service to fetch and display the signed update.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Pushctl Laravel Sdk! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Pushctl](https://github.com/pushctl)
- [Flowgistics](https://flowgistics.nl)
- [All Contributors](../../contributors)

## License

Pushctl Laravel Sdk is open-sourced software licensed under the [MIT license](LICENSE.md).
