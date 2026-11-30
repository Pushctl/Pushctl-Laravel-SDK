# Release Notes

## [Unreleased](https://github.com/Pushctl/Pushctl-Laravel-SDK/compare/v0.2.0...master)

- Add typed Android and iOS notification options, action buttons, and inline reply configuration.
- Add localization, platform targeting, and background-data options to the message builder.
- Accept native FCM messages and APNs headers and bodies alongside the existing platform overrides.
- Add direct FCM sends and dry runs for topics, conditions, and installations, plus direct APNs sends to registered targets and Live Activity channels.
- Add Live Activity start, update, and end payload builders and APNs broadcast channel management.
- Register, list, and remove server-managed Apple targets and list targets registered by the iOS SDK.

## [v0.2.0](https://github.com/Pushctl/Pushctl-Laravel-SDK/releases/tag/v0.2.0) - 2026-08-14

- Add a Laravel notification channel for sending visible and data-only Pushctl notifications.
- Add fluent message options for delivery, platform-specific payloads, and idempotency.
- Add direct notification sending through the container-bound client and facade.
- Add publishable configuration and support for Laravel 12 and 13 on PHP 8.3 through 8.5.
- Publish the package as `pushctl/pushctl-laravel` under the `Pushctl\PushctlLaravel` namespace.
