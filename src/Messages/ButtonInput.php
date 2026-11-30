<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class ButtonInput
{
    public function __construct(
        public ?string $placeholder = null,
        public ?string $buttonText = null,
    ) {}

    /** @return array{placeholder?: string, button_text?: string} */
    public function toArray(): array
    {
        return array_filter([
            'placeholder' => $this->placeholder,
            'button_text' => $this->buttonText,
        ], static fn (?string $value): bool => $value !== null);
    }
}
