<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class NowPlayingSession
{
    /**
     * @param  'start'|'update'|'end'  $event
     * @param  array<string, mixed>  $attributes
     */
    private function __construct(
        private string $event,
        private int $timestamp,
        private array $attributes,
    ) {
        $id = $attributes['id'] ?? null;

        if (! is_string($id) || $id === '') {
            throw new InvalidArgumentException('Now Playing attributes require a session ID.');
        }
    }

    /** @param array<string, mixed> $attributes */
    public static function start(array $attributes, ?int $timestamp = null): self
    {
        return new self('start', $timestamp ?? time(), $attributes);
    }

    /** @param array<string, mixed> $attributes */
    public static function update(array $attributes, ?int $timestamp = null): self
    {
        return new self('update', $timestamp ?? time(), $attributes);
    }

    public static function end(string $sessionId, ?int $timestamp = null): self
    {
        return new self('end', $timestamp ?? time(), ['id' => $sessionId]);
    }

    /** @return array{aps: array{event: 'start'|'update'|'end', timestamp: int, attributes: array<string, mixed>}} */
    public function toArray(): array
    {
        return ['aps' => [
            'event' => $this->event,
            'timestamp' => $this->timestamp,
            'attributes' => $this->attributes,
        ]];
    }
}
