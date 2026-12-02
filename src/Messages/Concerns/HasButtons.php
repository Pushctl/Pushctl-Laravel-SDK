<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Concerns;

use InvalidArgumentException;
use Pushctl\PushctlLaravel\Messages\Button;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/**
 * @mixin PushctlMessage
 */
trait HasButtons
{
    /**
     * Add an action button on Android and iOS.
     */
    public function button(Button $button): static
    {
        $buttons = $this->options['buttons'] ?? [];
        $buttons = [...(is_array($buttons) ? $buttons : []), $button->toArray()];

        if (count($buttons) > 4) {
            throw new InvalidArgumentException('A Pushctl notification can have at most 4 buttons.');
        }

        $this->options['buttons'] = $buttons;

        return $this;
    }

    /**
     * Replace the action buttons on Android and iOS.
     */
    public function buttons(Button ...$buttons): static
    {
        unset($this->options['buttons']);

        foreach ($buttons as $button) {
            $this->button($button);
        }

        return $this;
    }
}
