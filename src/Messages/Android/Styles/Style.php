<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Traits\Conditionable;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;

/**
 * An expanded Android notification style rendered by the Pushctl Android SDK.
 *
 * @implements Arrayable<array-key, mixed>
 */
abstract class Style implements Arrayable
{
    use Conditionable;
    use HasAttributes;

    protected function __construct(AndroidNotificationStyle $type)
    {
        $this->attributes = ['type' => $type->value];
    }
}
