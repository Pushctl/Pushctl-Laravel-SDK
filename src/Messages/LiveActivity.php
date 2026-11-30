<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class LiveActivity
{
    /** @param array<string, mixed> $aps */
    private function __construct(private array $aps) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $contentState
     * @param  array<string, mixed>  $alert
     */
    public static function start(
        string $attributesType,
        array $attributes,
        array $contentState,
        array $alert,
        ?int $timestamp = null,
        ?int $staleDate = null,
        ?float $relevanceScore = null,
        bool $inputPushToken = false,
        ?string $inputPushChannel = null,
    ): self {
        if ($inputPushToken && $inputPushChannel !== null) {
            throw new InvalidArgumentException('Choose an update token or a channel for this Live Activity.');
        }

        return new self(self::fields('start', $contentState, $timestamp, $alert, $relevanceScore) + array_filter([
            'attributes-type' => $attributesType,
            'attributes' => (object) $attributes,
            'stale-date' => $staleDate,
            'input-push-token' => $inputPushToken ? 1 : null,
            'input-push-channel' => $inputPushChannel,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  array<string, mixed>  $contentState
     * @param  array<string, mixed>|null  $alert
     */
    public static function update(
        array $contentState,
        ?int $timestamp = null,
        ?array $alert = null,
        ?int $staleDate = null,
        ?float $relevanceScore = null,
    ): self {
        return new self(self::fields('update', $contentState, $timestamp, $alert, $relevanceScore) + (
            $staleDate === null ? [] : ['stale-date' => $staleDate]
        ));
    }

    /**
     * @param  array<string, mixed>  $contentState
     * @param  array<string, mixed>|null  $alert
     */
    public static function end(
        array $contentState,
        ?int $timestamp = null,
        ?array $alert = null,
        ?int $dismissalDate = null,
        ?float $relevanceScore = null,
    ): self {
        return new self(self::fields('end', $contentState, $timestamp, $alert, $relevanceScore) + (
            $dismissalDate === null ? [] : ['dismissal-date' => $dismissalDate]
        ));
    }

    /** @return array{aps: array<string, mixed>} */
    public function toArray(): array
    {
        return ['aps' => $this->aps];
    }

    /**
     * @param  'start'|'update'|'end'  $event
     * @param  array<string, mixed>  $contentState
     * @param  array<string, mixed>|null  $alert
     * @return array<string, mixed>
     */
    private static function fields(string $event, array $contentState, ?int $timestamp, ?array $alert, ?float $relevanceScore): array
    {
        return array_filter([
            'timestamp' => $timestamp ?? time(),
            'event' => $event,
            'content-state' => (object) $contentState,
            'alert' => $alert,
            'relevance-score' => $relevanceScore,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
