<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use InvalidArgumentException;

final readonly class IosCriticalSound
{
    public function __construct(
        public string $name = 'default',
        public ?float $volume = null,
        public bool $critical = true,
    ) {
        if ($volume !== null && (! is_finite($volume) || $volume < 0 || $volume > 1)) {
            throw new InvalidArgumentException('Pushctl critical sound volume must be between zero and one.');
        }
    }

    /** @return array{critical: 0|1, name: string, volume?: float} */
    public function toArray(): array
    {
        $sound = [
            'critical' => $this->critical ? 1 : 0,
            'name' => $this->name,
        ];

        if ($this->volume !== null) {
            $sound['volume'] = $this->volume;
        }

        return $sound;
    }
}
