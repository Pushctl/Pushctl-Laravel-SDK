<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class ApnsTarget
{
    /** @param 'target_id'|'channel_id'|'installation_id' $field */
    private function __construct(
        private string $field,
        private string $value,
        private ?ApnsEnvironment $environment = null,
    ) {
        if (trim($value) === '') {
            throw new InvalidArgumentException('A Pushctl APNs target must not be empty.');
        }
    }

    public static function registered(string $targetId, ?ApnsEnvironment $environment = null): self
    {
        return new self('target_id', $targetId, $environment);
    }

    public static function channel(string $channelId): self
    {
        return new self('channel_id', $channelId);
    }

    public static function installation(string $installationId): self
    {
        return new self('installation_id', $installationId);
    }

    /** @return non-empty-array<'target_id'|'channel_id'|'installation_id'|'apns_environment', string> */
    public function toArray(): array
    {
        return [
            $this->field => $this->value,
            ...($this->environment === null ? [] : ['apns_environment' => $this->environment->value]),
        ];
    }
}
