<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Support;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Contracts\Support\Arrayable;
use Pushctl\PushctlLaravel\Enums\ApnsPriority;
use stdClass;

/**
 * Converts builder values into the scalar shapes the Pushctl API expects.
 *
 * @internal
 */
final class Payload
{
    /**
     * Encode enums, dates, and arrayable values recursively.
     *
     * Firebase expects APNs headers as strings, so `$fcmHeaders` serializes
     * an `apns-priority` enum as a string instead of an integer.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $values
     * @return array<TKey, mixed>
     */
    public static function encode(array $values, bool $fcmHeaders = false): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = self::value($value, $fcmHeaders && $key === 'apns-priority', $fcmHeaders);
        }

        return $values;
    }

    /**
     * Set a value using "dot" notation.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function set(array $values, string $key, mixed $value): array
    {
        $segments = explode('.', $key, 2);
        $first = $segments[0];
        $rest = $segments[1] ?? null;

        if ($rest === null) {
            $values[$first] = $value;

            return $values;
        }

        $child = $values[$first] ?? [];
        $values[$first] = self::set(is_array($child) ? $child : [], $rest, $value);

        return $values;
    }

    /**
     * Remove a value using "dot" notation, along with any parents it leaves empty.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function forget(array $values, string $key): array
    {
        $segments = explode('.', $key, 2);
        $first = $segments[0];
        $rest = $segments[1] ?? null;

        if ($rest === null) {
            unset($values[$first]);

            return $values;
        }

        $child = $values[$first] ?? null;

        if (! is_array($child)) {
            return $values;
        }

        $child = self::forget($child, $rest);

        if ($child === []) {
            unset($values[$first]);
        } else {
            $values[$first] = $child;
        }

        return $values;
    }

    /**
     * Merge values recursively. Lists, such as buttons, are replaced as a whole.
     *
     * @param  array<array-key, mixed>  $base
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function merge(array $base, array $values): array
    {
        foreach ($values as $key => $value) {
            $current = $base[$key] ?? null;

            $base[$key] = is_array($value) && is_array($current) && ! array_is_list($value) && ! array_is_list($current)
                ? self::merge($current, $value)
                : $value;
        }

        return $base;
    }

    /**
     * Remove null values while keeping false, zero, and empty strings.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $values
     * @return array<TKey, mixed>
     */
    public static function filter(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Format an instant as an RFC 3339 UTC timestamp.
     */
    public static function date(DateTimeInterface|string $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return DateTimeImmutable::createFromInterface($value)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Encode a single value.
     */
    public static function value(mixed $value, bool $asString = false, bool $fcmHeaders = false): mixed
    {
        return match (true) {
            $value instanceof ApnsPriority && $asString => (string) $value->value,
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => self::date($value),
            $value instanceof Arrayable => self::encode($value->toArray(), $fcmHeaders),
            $value instanceof stdClass => self::object($value, $fcmHeaders),
            is_array($value) => self::encode($value, $fcmHeaders),
            default => $value,
        };
    }

    private static function object(stdClass $value, bool $fcmHeaders): stdClass
    {
        $properties = (array) $value;
        $encoded = self::encode($properties, $fcmHeaders);

        return $encoded === $properties ? $value : (object) $encoded;
    }
}
