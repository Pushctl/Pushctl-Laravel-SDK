<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class AndroidButtonOptions
{
    public function __construct(
        public ?AndroidSemanticAction $semanticAction = null,
        public ?bool $allowGeneratedReplies = null,
        public ?bool $contextual = null,
        public ?AndroidActionEmphasisHint $emphasisHint = null,
        public ?AndroidActionStyleHint $styleHint = null,
    ) {}

    /** @return array{semantic_action?: string, allow_generated_replies?: bool, contextual?: bool, emphasis_hint?: string, style_hint?: string} */
    public function toArray(): array
    {
        return array_filter([
            'semantic_action' => $this->semanticAction?->value,
            'allow_generated_replies' => $this->allowGeneratedReplies,
            'contextual' => $this->contextual,
            'emphasis_hint' => $this->emphasisHint?->value,
            'style_hint' => $this->styleHint?->value,
        ], static fn (string|bool|null $value): bool => $value !== null);
    }
}
