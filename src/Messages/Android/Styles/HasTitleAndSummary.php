<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

/**
 * @phpstan-require-extends Style
 */
trait HasTitleAndSummary
{
    /**
     * Replace the notification title while the notification is expanded.
     */
    public function title(?string $title): static
    {
        return $this->set('title', $title);
    }

    /**
     * Show a summary line below the expanded content.
     */
    public function summary(?string $summary): static
    {
        return $this->set('summary', $summary);
    }
}
