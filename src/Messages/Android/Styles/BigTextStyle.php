<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;

final class BigTextStyle extends Style
{
    use HasTitleAndSummary;

    public static function make(string $text): self
    {
        return (new self(AndroidNotificationStyle::BigText))->set('text', $text);
    }
}
