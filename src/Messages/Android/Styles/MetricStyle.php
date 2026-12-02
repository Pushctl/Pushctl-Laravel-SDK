<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android\Styles;

use Pushctl\PushctlLaravel\Enums\AndroidCriticalMetric;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationStyle;
use Pushctl\PushctlLaravel\Messages\Android\Metric;

/**
 * The Android 17 metric style with one to three metrics. Requires the optional native styles adapter.
 */
final class MetricStyle extends Style
{
    public static function make(Metric ...$metrics): self
    {
        $style = new self(AndroidNotificationStyle::Metric);

        foreach ($metrics as $metric) {
            $style->metric($metric);
        }

        return $style;
    }

    public function metric(Metric $metric): self
    {
        $metrics = $this->attributes['metrics'] ?? [];
        $this->attributes['metrics'] = [...(is_array($metrics) ? $metrics : []), $metric->toArray()];

        return $this;
    }

    /**
     * Choose the featured metric. The first metric is featured by default.
     */
    public function criticalMetric(AndroidCriticalMetric $metric): self
    {
        return $this->set('critical_metric', $metric);
    }
}
