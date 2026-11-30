<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class FcmTarget
{
    /** @param 'fcm_topic'|'fcm_condition'|'installation_id' $field */
    private function __construct(private string $field, private string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('A Pushctl FCM target must not be empty.');
        }
    }

    public static function topic(string $topic): self
    {
        return new self('fcm_topic', $topic);
    }

    public static function condition(string $condition): self
    {
        return new self('fcm_condition', $condition);
    }

    public static function installation(string $installationId): self
    {
        return new self('installation_id', $installationId);
    }

    /** @return non-empty-array<'fcm_topic'|'fcm_condition'|'installation_id', string> */
    public function toArray(): array
    {
        return [$this->field => $this->value];
    }
}
