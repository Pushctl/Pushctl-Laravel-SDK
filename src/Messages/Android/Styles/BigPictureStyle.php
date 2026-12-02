<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;

final class BigPictureStyle extends Style
{
    use HasTitleAndSummary;

    public static function make(string $image): self
    {
        return (new self(AndroidNotificationStyle::BigPicture))->set('image', $image);
    }
}
