<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;
use stdClass;

final readonly class NotificationButton
{
    public function __construct(
        public string $id,
        public string $text,
        public ?string $icon = null,
        public ?string $url = null,
        public ?string $behavior = null,
        public ?ButtonInput $input = null,
        public ?bool $destructive = null,
        public ?bool $authenticationRequired = null,
        public ?AndroidButtonOptions $android = null,
    ) {
        if (trim($id) === '' || trim($text) === '') {
            throw new InvalidArgumentException('Pushctl notification buttons require an ID and text.');
        }

        if ($behavior !== null && ! in_array($behavior, ['open', 'background'], true)) {
            throw new InvalidArgumentException('Pushctl button behavior must be open or background.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $input = $this->input?->toArray();
        $android = $this->android?->toArray();

        return array_filter([
            'id' => $this->id,
            'text' => $this->text,
            'icon' => $this->icon,
            'url' => $this->url,
            'behavior' => $this->behavior,
            'input' => $input === [] ? new stdClass : $input,
            'destructive' => $this->destructive,
            'authentication_required' => $this->authenticationRequired,
            'android' => $android === [] ? null : $android,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
