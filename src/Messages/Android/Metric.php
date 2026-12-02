<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages\Android;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use Pushctl\PushctlLaravel\Enums\AndroidMetricFormat;
use Pushctl\PushctlLaravel\Enums\AndroidMetricValueType;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticStyle;
use Pushctl\PushctlLaravel\Messages\Concerns\HasAttributes;
use Pushctl\PushctlLaravel\Support\Payload;

/**
 * A single value in an Android 17 metric style.
 *
 * @implements Arrayable<array-key, mixed>
 */
final class Metric implements Arrayable
{
    use HasAttributes;

    private function __construct(string $label, AndroidMetricValueType $type, int|float|string $value)
    {
        $this->attributes = ['label' => $label, 'value_type' => $type->value, 'value' => $value];
    }

    public static function integer(string $label, int $value, ?string $unit = null): self
    {
        return (new self($label, AndroidMetricValueType::Integer, $value))->unit($unit);
    }

    public static function decimal(string $label, float $value, ?string $unit = null, ?int $minFractionDigits = null, ?int $maxFractionDigits = null): self
    {
        foreach ([$minFractionDigits, $maxFractionDigits] as $digits) {
            if ($digits !== null && ($digits < 0 || $digits > 6)) {
                throw new InvalidArgumentException('Pushctl metric fraction digits must be between 0 and 6.');
            }
        }

        return (new self($label, AndroidMetricValueType::Decimal, $value))
            ->unit($unit)
            ->set('min_fraction_digits', $minFractionDigits)
            ->set('max_fraction_digits', $maxFractionDigits);
    }

    public static function text(string $label, string $value, ?string $unit = null): self
    {
        return (new self($label, AndroidMetricValueType::Text, $value))->unit($unit);
    }

    /**
     * A calendar date, such as `2026-12-01`.
     */
    public static function date(string $label, DateTimeInterface|string $value): self
    {
        return new self($label, AndroidMetricValueType::Date, $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value);
    }

    /**
     * A local time of day, such as `18:00`.
     */
    public static function time(string $label, DateTimeInterface|string $value): self
    {
        return new self($label, AndroidMetricValueType::Time, $value instanceof DateTimeInterface ? $value->format('H:i:s') : $value);
    }

    /**
     * A running countdown to the given instant.
     */
    public static function timer(string $label, DateTimeInterface|string $until): self
    {
        return new self($label, AndroidMetricValueType::Timer, Payload::date($until));
    }

    /**
     * A running stopwatch from the given instant.
     */
    public static function stopwatch(string $label, DateTimeInterface|string $since): self
    {
        return new self($label, AndroidMetricValueType::Stopwatch, Payload::date($since));
    }

    public static function pausedTimer(string $label, int $remainingMilliseconds): self
    {
        return new self($label, AndroidMetricValueType::PausedTimer, $remainingMilliseconds);
    }

    public static function pausedStopwatch(string $label, int $elapsedMilliseconds): self
    {
        return new self($label, AndroidMetricValueType::PausedStopwatch, $elapsedMilliseconds);
    }

    public function unit(?string $unit): self
    {
        return $this->set('unit', $unit);
    }

    public function format(AndroidMetricFormat $format): self
    {
        return $this->set('format', $format);
    }

    public function semanticStyle(AndroidSemanticStyle $style): self
    {
        return $this->set('semantic_style', $style);
    }
}
