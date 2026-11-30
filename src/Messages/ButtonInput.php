<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class ButtonInput
{
    /**
     * @param  list<string>|null  $choices
     * @param  'auto'|'disabled'|'enabled'|null  $editChoicesBeforeSending
     */
    public function __construct(
        public ?string $placeholder = null,
        public ?string $buttonText = null,
        public ?array $choices = null,
        public ?bool $allowFreeFormInput = null,
        public ?string $editChoicesBeforeSending = null,
    ) {}

    /** @return array{placeholder?: string, button_text?: string, choices?: list<string>, allow_free_form_input?: bool, edit_choices_before_sending?: string} */
    public function toArray(): array
    {
        return array_filter([
            'placeholder' => $this->placeholder,
            'button_text' => $this->buttonText,
            'choices' => $this->choices,
            'allow_free_form_input' => $this->allowFreeFormInput,
            'edit_choices_before_sending' => $this->editChoicesBeforeSending,
        ], static fn (string|array|bool|null $value): bool => $value !== null);
    }
}
