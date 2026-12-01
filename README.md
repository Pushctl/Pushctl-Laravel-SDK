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
use Pushctl\PushctlLaravel\Messages\NotificationPriority;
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
            ->priority(NotificationPriority::High)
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

Send a tracked notification from application code with the Pushctl client:

```php
use Pushctl\PushctlLaravel\Pushctl;

app(Pushctl::class)->send(
    PushctlMessage::create('Hello')->with('context', 'welcome'),
    ['external-user-1', 'external-user-2'],
);
```

### Platform options and buttons

Use `androidOptions` and `iosOptions` for settings that apply to a specific platform. The same message builder works in `toPushctl` and with the Pushctl client.

```php
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosAlert;
use Pushctl\PushctlLaravel\Messages\IosInterruptionLevel;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\NotificationButton;
use Pushctl\PushctlLaravel\Messages\NotificationButtonBehavior;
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
        interruptionLevel: IosInterruptionLevel::Active,
    ))
    ->buttons(new NotificationButton('view_order', 'View order', url: 'myapp://orders/8392', behavior: NotificationButtonBehavior::Open));
```

- Android options cover app resources and localization, notification channels, replacement, visibility, groups, sounds, vibration, lights, styles, and progress. The receiving app controls native features that depend on local resources and settings.
- For a receiving app with the opt-in Android adapter, use `AndroidNotificationStyle::Metric` as `style['type']` with `metrics` for Android 17 metrics, or use `AndroidNotificationStyle::Progress` with `points` and `segments` for Android 16 progress templates. Include title and body content for older receivers.
- iOS options cover the APNs alert, badge, sound, category, thread, interruption level, relevance score, Focus filter, and attachments. Use `IosAttachment` to configure optional thumbnail visibility, timing, and clipping. Use `IosCriticalSound` when the receiving app supports Critical Alerts. A badge of `0` clears the badge.
- `buttons` applies the same button definitions to both platforms. Set `buttons` on `AndroidOptions` or `IosOptions` to override that list for one platform. The receiving app handles the action ID. Set `input` to a `ButtonInput` for inline replies and use `NotificationButtonBehavior::Background` for native background actions. iOS action categories and rich media require the corresponding receiving SDK setup.
- For Android buttons, use `android: new AndroidButtonOptions(semanticAction: AndroidSemanticAction::Reply, allowGeneratedReplies: false)` to customize the action. Use `new ButtonInput(choices: ['On my way', 'Running late'], allowFreeFormInput: false)` to offer preset replies only. Apps with the optional Android 17 native styles adapter can also use the `AndroidActionEmphasisHint` and `AndroidActionStyleHint` enums.
- Use `platforms(NotificationPlatform::Ios)` or `platforms(NotificationPlatform::Android)` to restrict a send. Use `background()` for data updates intended for a receiving app with background handling configured.

Use `fcm` for FCM HTTP v1 message fields and `apns` for a native APNs body and headers. Fields such as FCM notification delegation apply only when FCM handles presentation. The existing `android` and `ios` methods still use the original platform override format.

Import the option enums from `Pushctl\PushctlLaravel\Messages`. Use `FcmPriority` and `FcmNotificationProxy` for native Firebase values and `ApnsPushType` and `ApnsPriority` for Apple headers. The SDK serializes each case to its provider value.

```php
use Pushctl\PushctlLaravel\Messages\ApnsPriority;
use Pushctl\PushctlLaravel\Messages\NotificationPlatform;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

$message = PushctlMessage::create()
    ->platforms(NotificationPlatform::Ios)
    ->apns(headers: ['apns-priority' => ApnsPriority::Normal], payload: ['aps' => ['badge' => 0]]);
```

To route a tracked iOS send through Firebase, select `IosTransport::Fcm` and put the optional Apple-specific Firebase fields in `fcm.apns`. Configure Firebase for the iOS app in Pushctl and register the receiving installation with the native iOS SDK first. Pushctl uses APNs by default.

```php
use Pushctl\PushctlLaravel\Messages\IosTransport;

$message = PushctlMessage::create('Order ready')
    ->platforms(NotificationPlatform::Ios)
    ->iosTransport(IosTransport::Fcm)
    ->fcm(['apns' => ['fcm_options' => ['analytics_label' => 'ios_orders']]]);
```

### Firebase topic subscriptions

Manage topic membership for an active Android or Firebase-enabled iOS installation with its Pushctl installation ID and a server token with `notifications:send`. Use `subscribeToFcmTopic` to create a subscription and `unsubscribeFromFcmTopic` to remove it. Use `getFcmTopicSubscription` for one membership and `listFcmTopicSubscriptions` for a page. Pass the returned `data.next_page_token` as `pageToken` for the next page. To ensure a subscription exists when retrying, use `updateFcmTopicSubscription($installationId, $topic, allowMissing: true)`. The Firebase service account needs permissions for the matching [FCM topic subscription operation](https://firebase.google.com/docs/reference/fcm/fcmtopics/rest/v1/projects.registrations.topicSubscriptions).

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
