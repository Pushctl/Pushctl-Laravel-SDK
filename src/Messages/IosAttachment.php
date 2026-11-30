<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class IosAttachment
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
        return ['url' => $this->url] + array_filter([
            'id' => $this->id,
            'type_hint' => $this->typeHint,
            'thumbnail_hidden' => $this->thumbnailHidden,
            'thumbnail_time' => $this->thumbnailTime,
            'thumbnail_clipping_rect' => $this->thumbnailClippingRect,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
