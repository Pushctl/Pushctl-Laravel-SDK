<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticStyle;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * The Android 16 progress template. Requires the optional native styles adapter.
 *
 * Set the progress values with `progress()` on the message or Android options.
 */
final class ProgressStyle extends Style
{
    public static function make(): self
    {
        return new self(AndroidNotificationStyle::Progress);
    }

    /**
     * Add a segment. Segment lengths should add up to the progress maximum.
     */
    public function segment(int $length, ?string $color = null, ?AndroidSemanticStyle $semanticStyle = null, ?int $id = null): self
    {
        return $this->append('segments', ['length' => $length, 'id' => $id, 'color' => $color, 'semantic_style' => $semanticStyle?->value]);
    }

    /**
     * Add a milestone at a position between 1 and the progress maximum.
     */
    public function point(int $position, ?string $color = null, ?AndroidSemanticStyle $semanticStyle = null, ?int $id = null): self
    {
        return $this->append('points', ['position' => $position, 'id' => $id, 'color' => $color, 'semantic_style' => $semanticStyle?->value]);
    }

    public function styledByProgress(bool $styled = true): self
    {
        return $this->set('styled_by_progress', $styled);
    }

    /**
     * Set the drawable names for the tracker and the start and end of the bar.
     */
    public function icons(?string $tracker = null, ?string $start = null, ?string $end = null): self
    {
        return $this->set('tracker_icon', $tracker)->set('start_icon', $start)->set('end_icon', $end);
    }

    /**
     * @param  'segments'|'points'  $key
     * @param  array<string, mixed>  $item
     */
    private function append(string $key, array $item): self
    {
        $items = $this->attributes[$key] ?? [];
        $this->attributes[$key] = [...(is_array($items) ? $items : []), Payload::filter($item)];

        return $this;
    }
}
