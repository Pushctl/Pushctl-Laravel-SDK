<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class IosAlert
{
    /**
     * @param  list<string>|null  $titleLocArgs
     * @param  list<string>|null  $subtitleLocArgs
     * @param  list<string>|null  $bodyLocArgs
     */
    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?string $body = null,
        public ?string $launchImage = null,
        public ?string $titleLocKey = null,
        public ?array $titleLocArgs = null,
        public ?string $subtitleLocKey = null,
        public ?array $subtitleLocArgs = null,
        public ?string $bodyLocKey = null,
        public ?array $bodyLocArgs = null,
    ) {}

    /** @return array<string, string|list<string>> */
    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'body' => $this->body,
            'launch-image' => $this->launchImage,
            'title-loc-key' => $this->titleLocKey,
            'title-loc-args' => $this->titleLocArgs,
            'subtitle-loc-key' => $this->subtitleLocKey,
            'subtitle-loc-args' => $this->subtitleLocArgs,
            'loc-key' => $this->bodyLocKey,
            'loc-args' => $this->bodyLocArgs,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
