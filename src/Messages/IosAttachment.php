<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use Illuminate\Contracts\Support\Arrayable;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * Media attached by the Pushctl Notification Service Extension.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class IosAttachment implements Arrayable
{
    /** @param array{x: int|float, y: int|float, width: int|float, height: int|float}|null $thumbnailClippingRect */
    public function __construct(
        public string $url,
        public ?string $id = null,
        public ?string $typeHint = null,
        public ?bool $thumbnailHidden = null,
        public ?float $thumbnailTime = null,
        public ?array $thumbnailClippingRect = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['url' => $this->url] + Payload::filter([
            'id' => $this->id,
            'type_hint' => $this->typeHint,
            'thumbnail_hidden' => $this->thumbnailHidden,
            'thumbnail_time' => $this->thumbnailTime,
            'thumbnail_clipping_rect' => $this->thumbnailClippingRect,
        ]);
    }
}
