<?php

declare(strict_types=1);

use Pest\Expectation;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;
use Pushctl\PushctlLaravel\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * Assert that a message produces the given API request body, ignoring key order.
 *
 * Omitted `notification` and `data` sections must be empty on the message.
 */
expect()->extend('toMatchRequest', function (string $json): Expectation {
    $message = $this->value;

    if (! $message instanceof PushctlMessage) {
        throw new InvalidArgumentException('toMatchRequest expects a PushctlMessage.');
    }

    $expected = json_decode($json, flags: JSON_THROW_ON_ERROR);
    $actual = $message->toArray();

    $notification = array_filter($actual['notification'], static fn (?string $value): bool => $value !== null);

    expect(canonical_json($notification === [] ? new stdClass : $notification))
        ->toBe(canonical_json($expected->notification ?? new stdClass), 'notification')
        ->and(canonical_json($actual['data'] === [] ? new stdClass : $actual['data']))
        ->toBe(canonical_json($expected->data ?? new stdClass), 'data')
        ->and(canonical_json($actual['options'] === [] ? new stdClass : $actual['options']))
        ->toBe(canonical_json($expected->options ?? new stdClass), 'options');

    return $this;
});

/**
 * Encode a value as JSON with object keys sorted recursively.
 */
function canonical_json(mixed $value): string
{
    return json_encode(sort_json_keys(json_decode(json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION))), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function sort_json_keys(mixed $value): mixed
{
    if ($value instanceof stdClass) {
        $properties = get_object_vars($value);
        ksort($properties);

        return (object) array_map(sort_json_keys(...), $properties);
    }

    return is_array($value) ? array_map(sort_json_keys(...), $value) : $value;
}
