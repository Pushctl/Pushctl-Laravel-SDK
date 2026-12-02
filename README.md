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

Push notifications for Laravel, powered by [Pushctl](https://pushctl.com). Send rich Android and iOS notifications, buttons and replies, Live Updates, and silent data updates through Laravel's notification system.

```php
use Pushctl\PushctlLaravel\Messages\Button;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

public function via(object $notifiable): array
{
    return ['pushctl'];
}

public function toPushctl(object $notifiable): PushctlMessage
{
    return PushctlMessage::create('Order ready', 'Your order is ready for pickup.')
        ->actionUrl("myapp://orders/{$this->order->id}")
        ->with('order_id', $this->order->id)
        ->highPriority()
        ->button(Button::open('view', 'View order'));
}
```

## Installation

Install the package via Composer:

```bash
composer require pushctl/pushctl-laravel
```

Add an application token with **Server send** access to your `.env` file:

```dotenv
PUSHCTL_TOKEN=your-application-token
```

Optionally, publish the configuration file:

```bash
php artisan vendor:publish --tag="pushctl-config"
```

## Usage

Return the external user ID your mobile app registered with from your notifiable model:

```php
use Illuminate\Notifications\Notification;

public function routeNotificationForPushctl(Notification $notification): string|int|array
{
    return $this->id;
}
```

Then send notifications as usual:

```php
$user->notify(new OrderReady($order));
```

Or send a message directly:

```php
use Pushctl\PushctlLaravel\Facades\Pushctl;

Pushctl::send(PushctlMessage::create('Welcome!'), ['user-1', 'user-2']);
```

### Building messages

```php
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\IosOptions;

PushctlMessage::create('Order ready', 'Pick up at counter 2.')
    ->subtitle('Order #8392')
    ->translate('nl', 'Bestelling klaar', 'Haal je bestelling op bij balie 2.')
    ->group('orders')
    ->idempotencyKey("order-ready:{$order->id}")
    ->button(Button::reply('reply', 'Reply', placeholder: 'Write a message'))
    ->android(fn (AndroidOptions $android) => $android->channel('orders')->bigText($order->instructions))
    ->ios(fn (IosOptions $ios) => $ios->timeSensitive());
```

### Live Updates

```php
PushctlMessage::create('Delivery started', 'Your courier is on the way.')
    ->onlyAndroid()
    ->startLiveUpdate("delivery-{$order->id}", shortText: '15 min')
    ->progress(10);
```

Continue with `updateLiveUpdate()` and finish with `endLiveUpdate()` using the same key.

### Silent updates

```php
PushctlMessage::silent(['type' => 'refresh_orders']);
```

## Documentation

Read the full documentation at [docs.pushctl.com](https://docs.pushctl.com/sdks/laravel/quickstart). Upgrading from 0.3? See the [upgrade guide](UPGRADE.md).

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
