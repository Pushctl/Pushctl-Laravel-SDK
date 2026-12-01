<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel\Messages;

/**
 * @phpstan-type Person array{name: string, key?: string, uri?: string, bot?: bool, important?: bool, icon?: string}
 * @phpstan-type Metric array{label: string, value_type: AndroidMetricValueType, value: int|float|string, unit?: string, format?: AndroidMetricFormat, min_fraction_digits?: int, max_fraction_digits?: int, semantic_style?: AndroidSemanticStyle}
 * @phpstan-type ProgressPoint array{position: int, id?: int, color?: string, semantic_style?: AndroidSemanticStyle}
 * @phpstan-type ProgressSegment array{length: int, id?: int, color?: string, semantic_style?: AndroidSemanticStyle}
 * @phpstan-type Style array{type: AndroidNotificationStyle, title?: string, summary?: string, text?: string, image?: string, lines?: list<string>, person?: Person, conversation_title?: string, group_conversation?: bool, messages?: list<array{text: string, timestamp: int|string, person?: Person}>, kind?: AndroidCallKind, answer_action?: string, decline_action?: string, hang_up_action?: string, is_video?: bool, verification_text?: string, verification_icon?: string, answer_button_color?: string, decline_button_color?: string, metrics?: non-empty-list<Metric>, critical_metric?: AndroidCriticalMetric, points?: list<ProgressPoint>, segments?: list<ProgressSegment>, styled_by_progress?: bool, tracker_icon?: string, start_icon?: string, end_icon?: string}
 */
final readonly class AndroidOptions
{
    /**
     * @param  list<string>|null  $bodyLocArgs
     * @param  list<string>|null  $titleLocArgs
     * @param  list<string>|null  $vibrateTimings
     * @param  array{color: array{red?: int|float, green?: int|float, blue?: int|float, alpha?: int|float}, light_on_duration: string, light_off_duration: string}|null  $lightSettings
     * @param  array{max?: int, current?: int, indeterminate?: bool}|null  $progress
     * @param  Style|null  $style
     * @param  array{shortcut_id: string, desired_height?: int, auto_expand?: bool, suppress_notification?: bool}|null  $bubble
     * @param  bool|array{event: AndroidLiveUpdateEvent, short_critical_text?: string}|null  $liveUpdate
     * @param  list<NotificationButton>|null  $buttons
     * @param  list<array{text: string, semantic_style?: AndroidSemanticStyle}>|null  $semanticText
     */
    public function __construct(
        public ?string $title = null,
        public ?string $body = null,
        public ?string $icon = null,
        public ?string $color = null,
        public ?string $sound = null,
        public ?string $tag = null,
        public ?string $clickAction = null,
        public ?string $bodyLocKey = null,
        public ?array $bodyLocArgs = null,
        public ?string $titleLocKey = null,
        public ?array $titleLocArgs = null,
        public ?string $channelId = null,
        public ?string $ticker = null,
        public ?bool $sticky = null,
        public ?string $eventTime = null,
        public ?bool $localOnly = null,
        public ?AndroidNotificationPriority $notificationPriority = null,
        public ?bool $defaultSound = null,
        public ?bool $defaultVibrateTimings = null,
        public ?bool $defaultLightSettings = null,
        public ?array $vibrateTimings = null,
        public ?AndroidNotificationVisibility $visibility = null,
        public ?int $notificationCount = null,
        public ?array $lightSettings = null,
        public ?string $image = null,
        public ?int $id = null,
        public ?string $largeIcon = null,
        public ?string $subtitle = null,
        public ?string $group = null,
        public ?bool $groupSummary = null,
        public ?AndroidGroupAlertBehavior $groupAlertBehavior = null,
        public ?string $sortKey = null,
        public ?AndroidNotificationCategory $category = null,
        public ?int $timeoutAfterMs = null,
        public ?bool $showWhen = null,
        public ?bool $usesChronometer = null,
        public ?bool $chronometerCountDown = null,
        public ?bool $onlyAlertOnce = null,
        public ?bool $ongoing = null,
        public ?bool $silent = null,
        public ?bool $colorized = null,
        public ?string $shortcutId = null,
        public ?array $progress = null,
        public ?array $style = null,
        public ?array $bubble = null,
        public bool|array|null $liveUpdate = null,
        public ?array $buttons = null,
        public ?AndroidBadgeIconType $badgeIconType = null,
        public ?string $settingsText = null,
        public ?bool $allowSystemGeneratedContextualActions = null,
        public ?array $semanticText = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return NotificationPayloadValues::encode(array_filter([
            'title' => $this->title,
            'body' => $this->body,
            'icon' => $this->icon,
            'color' => $this->color,
            'sound' => $this->sound,
            'tag' => $this->tag,
            'click_action' => $this->clickAction,
            'body_loc_key' => $this->bodyLocKey,
            'body_loc_args' => $this->bodyLocArgs,
            'title_loc_key' => $this->titleLocKey,
            'title_loc_args' => $this->titleLocArgs,
            'channel_id' => $this->channelId,
            'ticker' => $this->ticker,
            'sticky' => $this->sticky,
            'event_time' => $this->eventTime,
            'local_only' => $this->localOnly,
            'notification_priority' => $this->notificationPriority?->value,
            'default_sound' => $this->defaultSound,
            'default_vibrate_timings' => $this->defaultVibrateTimings,
            'default_light_settings' => $this->defaultLightSettings,
            'vibrate_timings' => $this->vibrateTimings,
            'visibility' => $this->visibility?->value,
            'notification_count' => $this->notificationCount,
            'light_settings' => $this->lightSettings,
            'image' => $this->image,
            'id' => $this->id,
            'large_icon' => $this->largeIcon,
            'subtitle' => $this->subtitle,
            'group' => $this->group,
            'group_summary' => $this->groupSummary,
            'group_alert_behavior' => $this->groupAlertBehavior?->value,
            'sort_key' => $this->sortKey,
            'category' => $this->category?->value,
            'timeout_after_ms' => $this->timeoutAfterMs,
            'show_when' => $this->showWhen,
            'uses_chronometer' => $this->usesChronometer,
            'chronometer_count_down' => $this->chronometerCountDown,
            'only_alert_once' => $this->onlyAlertOnce,
            'ongoing' => $this->ongoing,
            'silent' => $this->silent,
            'colorized' => $this->colorized,
            'shortcut_id' => $this->shortcutId,
            'progress' => $this->progress,
            'style' => $this->style,
            'bubble' => $this->bubble,
            'live_update' => $this->liveUpdate,
            'buttons' => $this->buttons === null ? null : array_map(
                static fn (NotificationButton $button): array => $button->toArray(),
                $this->buttons,
            ),
            'badge_icon_type' => $this->badgeIconType?->value,
            'settings_text' => $this->settingsText,
            'allow_system_generated_contextual_actions' => $this->allowSystemGeneratedContextualActions,
            'semantic_text' => $this->semanticText,
        ], static fn (mixed $value): bool => $value !== null));
    }
}
