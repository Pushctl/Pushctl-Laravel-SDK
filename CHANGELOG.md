# Release Notes

## [v0.3.0](https://github.com/Pushctl/Pushctl-Laravel-SDK/releases/tag/v0.3.0) - 2026-12-01

- Add typed Android and iOS notification options, action buttons, and inline reply configuration.
- Use enums for fixed notification options, including priorities, button behavior, and platform-specific settings.
- Add localization, platform targeting, and background-data options to the message builder.
- Accept native FCM messages and APNs headers and bodies alongside the existing platform overrides.
- Select Firebase for tracked iOS delivery and pass Apple-specific Firebase options in `fcm.apns`.
- Manage Firebase topic subscriptions for Android and Firebase-enabled iOS installations.

## [v0.2.0](https://github.com/Pushctl/Pushctl-Laravel-SDK/releases/tag/v0.2.0) - 2026-08-14

- Add a Laravel notification channel for sending visible and data-only Pushctl notifications.
- Add fluent message options for delivery, platform-specific payloads, and idempotency.
- Add direct notification sending through the container-bound client and facade.
- Add publishable configuration and support for Laravel 12 and 13 on PHP 8.3 through 8.5.
- Publish the package as `pushctl/pushctl-laravel` under the `Pushctl\PushctlLaravel` namespace.
