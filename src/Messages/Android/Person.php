<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;

/**
 * A participant in an Android conversation or call.
 *
 * @implements Arrayable<array-key, mixed>
 */
final class Person implements Arrayable
{
    use Conditionable;
    use HasAttributes;

    public function __construct(string $name)
    {
        $this->attributes = ['name' => $name];
    }

    public static function make(string $name): self
    {
        return new self($name);
    }

    /**
     * Set a stable identifier for the person.
     */
    public function key(?string $key): self
    {
        return $this->set('key', $key);
    }

    /**
     * Link the person to a contact, such as a `tel:` or `mailto:` URI.
     */
    public function uri(?string $uri): self
    {
        return $this->set('uri', $uri);
    }

    public function icon(?string $icon): self
    {
        return $this->set('icon', $icon);
    }

    public function bot(bool $bot = true): self
    {
        return $this->set('bot', $bot);
    }

    public function important(bool $important = true): self
    {
        return $this->set('important', $important);
    }
}
