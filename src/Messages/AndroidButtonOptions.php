<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class AndroidButtonOptions
{
    /**
     * @param  'none'|'reply'|'mark_as_read'|'mark_as_unread'|'delete'|'archive'|'mute'|'unmute'|'thumbs_up'|'thumbs_down'|'call'|'play'|'pause'|'stop'|null  $semanticAction
     * @param  'auto'|'primary'|'secondary'|null  $emphasisHint
     * @param  'auto'|'text_only'|'icon_and_text'|'icon_only'|null  $styleHint
     */
    public function __construct(
        public ?string $semanticAction = null,
        public ?bool $allowGeneratedReplies = null,
        public ?bool $contextual = null,
        public ?string $emphasisHint = null,
        public ?string $styleHint = null,
    ) {}

    /** @return array{semantic_action?: string, allow_generated_replies?: bool, contextual?: bool, emphasis_hint?: string, style_hint?: string} */
    public function toArray(): array
    {
        return array_filter([
            'semantic_action' => $this->semanticAction,
            'allow_generated_replies' => $this->allowGeneratedReplies,
            'contextual' => $this->contextual,
            'emphasis_hint' => $this->emphasisHint,
            'style_hint' => $this->styleHint,
        ], static fn (string|bool|null $value): bool => $value !== null);
    }
}
