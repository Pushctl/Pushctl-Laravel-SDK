<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

use BackedEnum;
use stdClass;

/** @internal */
final class NotificationPayloadValues
{
    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $options
     * @return array<TKey, mixed>
     */
    public static function encode(array $options, bool $fcmHeaders = false): array
    {
        foreach ($options as $key => $value) {
            $options[$key] = match (true) {
                $value instanceof ApnsPriority && $fcmHeaders && $key === 'apns-priority' => (string) $value->value,
                $value instanceof BackedEnum => $value->value,
                $value instanceof stdClass => self::encodeObject($value, $fcmHeaders),
                is_array($value) => self::encode($value, $fcmHeaders),
                default => $value,
            };
        }

        return $options;
    }

    private static function encodeObject(stdClass $value, bool $fcmHeaders): stdClass
    {
        $properties = (array) $value;
        $encoded = self::encode($properties, $fcmHeaders);

        return $encoded === $properties ? $value : (object) $encoded;
    }
}
