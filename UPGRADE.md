# Upgrade Guide

## Upgrading to 0.4 from 0.3

Version 0.4 replaces the constructor-based option classes with fluent builders and moves the enums to their own namespace. Messages send the same API payloads, so receiving apps need no changes.

### Enums moved to `Pushctl\PushctlLaravel\Enums`

All enums moved from `Pushctl\PushctlLaravel\Messages` to `Pushctl\PushctlLaravel\Enums`. Their names and cases are unchanged. Update your imports:

```php
use Pushctl\PushctlLaravel\Enums\NotificationPriority;
```

### Platform options

| 0.3 | 0.4 |
| --- | --- |
| `androidOptions(new AndroidOptions(...))` | `android(fn (AndroidOptions $android) => ...)` |
| `iosOptions(new IosOptions(...))` | `ios(fn (IosOptions $ios) => ...)` |
| `android([...])`, `ios([...])` (platform overrides) | `platformOverrides(android: [...], ios: [...])` |
| `new IosAlert(...)` | `IosOptions` methods: `title`, `subtitle`, `body`, `titleResource`, `subtitleResource`, `bodyResource` |
| `new IosCriticalSound(...)` | `IosOptions::critical()` or `IosOptions::criticalSound()` |
| `new AndroidOptions(style: [...])` | `style()` with a style object, or `bigText`, `bigPicture`, `inbox` |

`AndroidOptions` and `IosOptions` are now fluent builders. Each constructor argument has a method, for example `channelId:` became `channel()` and `threadId:` became `threadId()`.

### Buttons

`NotificationButton`, `ButtonInput`, and `AndroidButtonOptions` are replaced by `Button`:

```php
Button::open('view', 'View order', $url);
Button::background('archive', 'Archive')->semanticAction(AndroidSemanticAction::Archive);
Button::reply('reply', 'Reply', placeholder: 'Write a reply');
Button::background('quick', 'Quick reply')->choices(['On my way', 'Running late'], allowFreeFormInput: false);
```

### Message internals

- The public `$message->idempotencyKey` property is replaced by `getIdempotencyKey()`.
- `toArray()` no longer accepts recipients and returns the request body without them.
