<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;

final class InboxStyle extends Style
{
    use HasTitleAndSummary;

    /**
     * @param  list<string>  $lines
     */
    public static function make(array $lines = []): self
    {
        return (new self(AndroidNotificationStyle::Inbox))->set('lines', $lines);
    }

    public function line(string $line): self
    {
        $lines = $this->attributes['lines'] ?? [];
        $this->attributes['lines'] = [...(is_array($lines) ? $lines : []), $line];

        return $this;
    }
}
