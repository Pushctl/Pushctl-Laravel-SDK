---
name: pushctl-laravel-development
description: >
  Configure and apply the Pushctl Laravel Sdk package in Laravel applications.
license: MIT
metadata:
  author: Pushctl
---

# Pushctl Laravel Sdk

Use this skill when a Laravel application needs to integrate the Pushctl Laravel Sdk package.

## Primary Goal

- apply the `pushctl/pushctl-laravel` package's public API in the smallest correct way

## Workflow

### 1. Inspect the Laravel app context

- confirm the app is a Laravel project
- inspect the target code paths where the package should be applied

### 2. Apply the package's public API

- configure `PUSHCTL_TOKEN` (and `PUSHCTL_URL` only for a different origin)
- return `'pushctl'` (or `Pushctl\PushctlLaravel\Channels\PushctlChannel::class`) from the notification's `via` method
- return a `Pushctl\PushctlLaravel\Messages\PushctlMessage` from `toPushctl`
- return external user IDs (string, int, array, or collection) from `routeNotificationForPushctl` on the notifiable
- use the `Pushctl\PushctlLaravel\Facades\Pushctl::send($message, $userIds)` facade only when sending outside Laravel's notification system
- build content with `create($title, $body)`, `subtitle`, `imageUrl`, `actionUrl`, `with`, `data`, and `translate($locale, $title, $body)`
- set delivery with `highPriority`, `ttl`, `collapseId`, `onlyAndroid`, `onlyIos`, `group`, `badge`, `clearBadge`, and `idempotencyKey`
- add buttons with `button(Button::open(...))`, `Button::background(...)`, and `Button::reply(...)`
- configure Android with `android(fn (AndroidOptions $android) => ...)` and iOS with `ios(fn (IosOptions $ios) => ...)`
- use the style objects in `Pushctl\PushctlLaravel\Messages\Android\Styles` (`MessagingStyle`, `CallStyle`, `ProgressStyle`, `MetricStyle`) with `$android->style(...)`
- send Android Live Updates with `startLiveUpdate($key)`, `updateLiveUpdate($key)`, and `endLiveUpdate($key)` using the same key, plus `progress()`
- send background data with `PushctlMessage::silent($data)`
- import enums from `Pushctl\PushctlLaravel\Enums`
- use `fcm()`, `apns()`, and `viaFirebaseOnIos()` for native provider fields
- use `option('dot.path', $value)` for API options without a dedicated method
- use `subscribeToFcmTopic`, `unsubscribeFromFcmTopic`, and the other topic methods to manage membership by Pushctl installation ID

## Rules, References, and Templates

Read before executing:

- no additional resource files for this skill

## Examples

```php
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\Button;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

public function via(object $notifiable): array
{
    return ['pushctl'];
}

public function toPushctl(object $notifiable): PushctlMessage
{
    return PushctlMessage::create('Order ready', 'Your order is ready.')
        ->actionUrl("myapp://orders/{$this->order->id}")
        ->with('order_id', $this->order->id)
        ->highPriority()
        ->button(Button::open('view', 'View order'))
        ->android(fn (AndroidOptions $android) => $android->channel('orders'))
        ->ios(fn (IosOptions $ios) => $ios->threadId('orders')->timeSensitive());
}
```

```php
PushctlMessage::create('Delivery started', 'Your courier is on the way.')
    ->onlyAndroid()
    ->startLiveUpdate("delivery-{$order->id}", shortText: '15 min')
    ->progress(10);
```

## Anti-patterns

- do not document package internals here; keep the skill focused on adoption in Laravel apps
- do not send provider device tokens; Pushctl routes notifications by the application's external user IDs
- do not use iOS Live Activities; Live Updates are Android-only, so combine them with `onlyAndroid()`
