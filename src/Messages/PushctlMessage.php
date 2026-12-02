<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAppearance;
use Pushctl\PushctlLaravel\Messages\Concerns\HasButtons;
use Pushctl\PushctlLaravel\Messages\Concerns\HasContent;
use Pushctl\PushctlLaravel\Messages\Concerns\HasDeliveryOptions;
use Pushctl\PushctlLaravel\Messages\Concerns\HasLiveUpdates;
use Pushctl\PushctlLaravel\Messages\Concerns\HasPlatformOptions;
use Pushctl\PushctlLaravel\Messages\Concerns\HasProviderPayloads;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * A Pushctl push notification for Android and iOS.
 *
 * @implements Arrayable<string, array<array-key, mixed>>
 */
final class PushctlMessage implements Arrayable
{
    use Conditionable;
    use HasAppearance;
    use HasButtons;
    use HasContent;
    use HasDeliveryOptions;
    use HasLiveUpdates;
    use HasPlatformOptions;
    use HasProviderPayloads;
    use Macroable;

    /** @var array{title?: string|null, body?: string|null, image_url?: string|null, action_url?: string|null} */
    private array $notification = [];

    /** @var array<array-key, mixed> */
    private array $data = [];

    /** @var array<array-key, mixed> */
    private array $options = [];

    private ?string $idempotencyKey = null;

    public function __construct(?string $title = null, ?string $body = null)
    {
        $this->title($title)->body($body);
    }

    /**
     * Create a visible notification.
     */
    public static function create(?string $title = null, ?string $body = null): self
    {
        return new self($title, $body);
    }

    /**
     * Create a background data message that does not show a notification.
     *
     * @param  array<string, mixed>  $data
     */
    public static function silent(array $data = []): self
    {
        return (new self)->data($data)->background();
    }

    /**
     * Set any notification option using "dot" notation. A null value removes the option.
     *
     * Use this for API options that do not have a dedicated method yet.
     */
    public function option(string $key, mixed $value): static
    {
        $this->options = $value === null
            ? Payload::forget($this->options, $key)
            : Payload::set($this->options, $key, Payload::value($value));

        return $this;
    }

    /**
     * Get the request body for the Pushctl notifications API, without the recipients.
     *
     * @return array{
     *     notification: array{title: string|null, body: string|null, image_url: string|null, action_url: string|null},
     *     data: array<array-key, mixed>,
     *     options: array<array-key, mixed>
     * }
     */
    public function toArray(): array
    {
        return [
            'notification' => [
                'title' => $this->notification['title'] ?? null,
                'body' => $this->notification['body'] ?? null,
                'image_url' => $this->notification['image_url'] ?? null,
                'action_url' => $this->notification['action_url'] ?? null,
            ],
            'data' => $this->data,
            'options' => $this->options,
        ];
    }
}
