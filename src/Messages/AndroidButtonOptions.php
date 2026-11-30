<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

final readonly class AndroidButtonOptions
{
    /** @param 'none'|'reply'|'mark_as_read'|'mark_as_unread'|'delete'|'archive'|'mute'|'unmute'|'thumbs_up'|'thumbs_down'|'call'|null $semanticAction */
    public function __construct(
        public ?string $semanticAction = null,
        public ?bool $allowGeneratedReplies = null,
        public ?bool $contextual = null,
    ) {}

    /** @return array{semantic_action?: string, allow_generated_replies?: bool, contextual?: bool} */
    public function toArray(): array
    {
        return array_filter([
            'semantic_action' => $this->semanticAction,
            'allow_generated_replies' => $this->allowGeneratedReplies,
            'contextual' => $this->contextual,
        ], static fn (string|bool|null $value): bool => $value !== null);
    }
}
