<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Support;

use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use Stringable;

/**
 * @internal
 */
final class Recipients
{
    /**
     * Normalize external user IDs into a unique list of strings.
     *
     * @return list<string>
     */
    public static function from(mixed $recipients): array
    {
        if ($recipients instanceof Arrayable) {
            $recipients = $recipients->toArray();
        }

        $userIds = [];

        foreach (is_iterable($recipients) ? $recipients : [$recipients] as $recipient) {
            if ($recipient === null) {
                continue;
            }

            if (! is_string($recipient) && ! is_int($recipient) && ! $recipient instanceof Stringable) {
                throw new InvalidArgumentException('Pushctl recipients must be external user IDs.');
            }

            $userIds[] = (string) $recipient;
        }

        return array_values(array_unique(array_filter($userIds, static fn (string $userId): bool => $userId !== '')));
    }
}
