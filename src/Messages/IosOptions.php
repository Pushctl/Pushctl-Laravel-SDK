<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class IosOptions
{
    /**
     * @param  array<string, string|int|ApnsPriority|ApnsPushType>  $headers
     * @param  list<IosAttachment>|null  $attachments
     * @param  list<NotificationButton>|null  $buttons
     */
    public function __construct(
        public string|IosAlert|null $alert = null,
        public ?int $badge = null,
        public string|IosCriticalSound|null $sound = null,
        public ?string $threadId = null,
        public ?string $category = null,
        public ?bool $contentAvailable = null,
        public ?bool $mutableContent = null,
        public ?string $targetContentId = null,
        public ?IosInterruptionLevel $interruptionLevel = null,
        public ?float $relevanceScore = null,
        public ?string $filterCriteria = null,
        public array $headers = [],
        public ?array $attachments = null,
        public ?array $buttons = null,
    ) {
        if ($badge !== null && $badge < 0) {
            throw new InvalidArgumentException('Pushctl badge must be zero or greater.');
        }

        if ($relevanceScore !== null && (! is_finite($relevanceScore) || $relevanceScore < 0 || $relevanceScore > 1)) {
            throw new InvalidArgumentException('Pushctl notification relevance score must be between zero and one.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $aps = array_filter([
            'alert' => $this->alert instanceof IosAlert ? $this->alert->toArray() : $this->alert,
            'badge' => $this->badge,
            'sound' => $this->sound instanceof IosCriticalSound ? $this->sound->toArray() : $this->sound,
            'thread-id' => $this->threadId,
            'category' => $this->category,
            'content-available' => $this->contentAvailable === null ? null : (int) $this->contentAvailable,
            'mutable-content' => $this->mutableContent === null ? null : (int) $this->mutableContent,
            'target-content-id' => $this->targetContentId,
            'interruption-level' => $this->interruptionLevel?->value,
            'relevance-score' => $this->relevanceScore,
            'filter-criteria' => $this->filterCriteria,
        ], static fn (mixed $value): bool => $value !== null);

        return [
            ...($aps === [] ? [] : ['aps' => $aps]),
            ...($this->headers === [] ? [] : ['headers' => NotificationPayloadValues::encode($this->headers)]),
            ...($this->attachments === null ? [] : ['attachments' => array_map(
                static fn (IosAttachment $attachment): array => $attachment->toArray(),
                $this->attachments,
            )]),
            ...($this->buttons === null ? [] : ['buttons' => array_map(
                static fn (NotificationButton $button): array => $button->toArray(),
                $this->buttons,
            )]),
        ];
    }
}
