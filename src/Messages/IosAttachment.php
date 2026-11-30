<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class IosAttachment
{
    public function __construct(
        public string $url,
        public ?string $id = null,
        public ?string $typeHint = null,
    ) {}

    /** @return array{url: string, id?: string, type_hint?: string} */
    public function toArray(): array
    {
        $attachment = ['url' => $this->url];

        if ($this->id !== null) {
            $attachment['id'] = $this->id;
        }

        if ($this->typeHint !== null) {
            $attachment['type_hint'] = $this->typeHint;
        }

        return $attachment;
    }
}
