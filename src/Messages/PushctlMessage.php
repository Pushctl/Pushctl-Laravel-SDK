<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final class PushctlMessage
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array{platform_overrides?: array{ios?: array<string, mixed>, android?: array<string, mixed>}, ...<string, mixed>} */
    private array $options = [];

    public ?string $idempotencyKey = null;

    private function __construct(
        private ?string $title = null,
        private ?string $body = null,
        private ?string $imageUrl = null,
        private ?string $actionUrl = null,
    ) {}

    public static function create(?string $title = null, ?string $body = null): self
    {
        return new self($title, $body);
    }

    public function title(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function body(?string $body): self
    {
        $this->body = $body;

        return $this;
    }

    public function imageUrl(?string $imageUrl): self
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }

    public function actionUrl(?string $actionUrl): self
    {
        $this->actionUrl = $actionUrl;

        return $this;
    }

    /** @param array<string, mixed> $data */
    public function data(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function with(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    public function ttl(int $seconds): self
    {
        if ($seconds < 0 || $seconds > 2_419_200) {
            throw new InvalidArgumentException('Pushctl TTL must be between 0 and 2419200 seconds.');
        }

        return $this->option(NotificationOption::Ttl, $seconds);
    }

    public function priority(NotificationPriority $priority): self
    {
        return $this->option(NotificationOption::Priority, $priority->value);
    }

    public function collapseId(string $collapseId): self
    {
        return $this->option(NotificationOption::CollapseId, $collapseId);
    }

    public function sound(string $sound): self
    {
        return $this->option(NotificationOption::Sound, $sound);
    }

    public function badge(int $badge): self
    {
        if ($badge < 0) {
            throw new InvalidArgumentException('Pushctl badge must be zero or greater.');
        }

        return $this->option(NotificationOption::Badge, $badge);
    }

    public function androidChannelId(string $channelId): self
    {
        return $this->option(NotificationOption::AndroidChannelId, $channelId);
    }

    public function iosCategory(string $category): self
    {
        return $this->option(NotificationOption::IosCategory, $category);
    }

    public function androidOptions(AndroidOptions $options): self
    {
        return $this->option(NotificationOption::Android, $options->toArray());
    }

    public function iosOptions(IosOptions $options): self
    {
        return $this->option(NotificationOption::Ios, $options->toArray());
    }

    public function iosTransport(IosTransport $transport): self
    {
        return $this->option(NotificationOption::IosTransport, $transport->value);
    }

    public function buttons(NotificationButton ...$buttons): self
    {
        return $this->option(NotificationOption::Buttons, array_map(
            static fn (NotificationButton $button): array => $button->toArray(),
            array_values($buttons),
        ));
    }

    public function background(bool $enabled = true): self
    {
        return $this->option(NotificationOption::Background, $enabled);
    }

    public function platforms(NotificationPlatform ...$platforms): self
    {
        if ($platforms === []) {
            throw new InvalidArgumentException('At least one Pushctl platform is required.');
        }

        return $this->option(NotificationOption::Platforms, array_values(array_unique(array_map(
            static fn (NotificationPlatform $platform): string => $platform->value,
            $platforms,
        ))));
    }

    /**
     * @param  array<string, string>  $title
     * @param  array<string, string>  $body
     */
    public function localization(array $title = [], array $body = [], ?string $defaultLocale = null): self
    {
        return $this->option(NotificationOption::Localization, [
            ...($title === [] ? [] : ['title' => $title]),
            ...($body === [] ? [] : ['body' => $body]),
            ...($defaultLocale === null ? [] : ['default_locale' => $defaultLocale]),
        ]);
    }

    /** @param array<string, mixed> $message */
    public function fcm(array $message): self
    {
        return $this->option(NotificationOption::Fcm, NotificationPayloadValues::encode($message, fcmHeaders: true));
    }

    /**
     * @param  array<string, string|int|ApnsPriority|ApnsPushType>  $headers
     * @param  array<string, mixed>  $payload
     */
    public function apns(array $headers = [], array $payload = []): self
    {
        return $this->option(NotificationOption::Apns, [
            ...($headers === [] ? [] : ['headers' => NotificationPayloadValues::encode($headers)]),
            ...($payload === [] ? [] : ['payload' => NotificationPayloadValues::encode($payload)]),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    public function ios(array $overrides): self
    {
        $this->options['platform_overrides']['ios'] = NotificationPayloadValues::encode($overrides);

        return $this;
    }

    /** @param array<string, mixed> $overrides */
    public function android(array $overrides): self
    {
        $this->options['platform_overrides']['android'] = NotificationPayloadValues::encode($overrides);

        return $this;
    }

    public function idempotencyKey(?string $idempotencyKey): self
    {
        $this->idempotencyKey = $idempotencyKey;

        return $this;
    }

    /**
     * @param  non-empty-list<string>  $recipients
     * @return array{
     *     recipients: array{user_ids: non-empty-list<string>},
     *     notification: array{title: string|null, body: string|null, image_url: string|null, action_url: string|null},
     *     data: array<string, mixed>,
     *     options: array<string, mixed>
     * }
     */
    public function toArray(array $recipients): array
    {
        return [
            'recipients' => ['user_ids' => $recipients],
            'notification' => [
                'title' => $this->title,
                'body' => $this->body,
                'image_url' => $this->imageUrl,
                'action_url' => $this->actionUrl,
            ],
            'data' => $this->data,
            'options' => $this->options,
        ];
    }

    private function option(NotificationOption $key, mixed $value): self
    {
        $this->options[$key->value] = $value;

        return $this;
    }
}
