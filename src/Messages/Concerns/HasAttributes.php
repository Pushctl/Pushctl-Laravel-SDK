<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use Pushctl\PushctlLaravel\Support\Payload;

/**
 * Stores the wire attributes of a fluent option builder.
 */
trait HasAttributes
{
    /** @var array<array-key, mixed> */
    protected array $attributes = [];

    /**
     * Set an attribute using "dot" notation. A null value removes the attribute.
     *
     * Use this for API fields that do not have a dedicated method yet.
     */
    public function set(string $key, mixed $value): static
    {
        $this->attributes = $value === null
            ? Payload::forget($this->attributes, $key)
            : Payload::set($this->attributes, $key, Payload::value($value));

        return $this;
    }

    /**
     * Merge raw attributes into the builder.
     *
     * @param  array<array-key, mixed>  $attributes
     */
    public function merge(array $attributes): static
    {
        $this->attributes = Payload::merge($this->attributes, Payload::encode($attributes));

        return $this;
    }

    /**
     * Get the builder's wire attributes.
     *
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }
}
