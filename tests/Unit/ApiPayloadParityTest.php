<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Pushctl\PushctlLaravel\Enums\AndroidActionEmphasisHint;
use Pushctl\PushctlLaravel\Enums\AndroidActionStyleHint;
use Pushctl\PushctlLaravel\Enums\AndroidBadgeIconType;
use Pushctl\PushctlLaravel\Enums\AndroidCriticalMetric;
use Pushctl\PushctlLaravel\Enums\AndroidGroupAlertBehavior;
use Pushctl\PushctlLaravel\Enums\AndroidMetricFormat;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationCategory;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationPriority;
use Pushctl\PushctlLaravel\Enums\AndroidNotificationVisibility;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticAction;
use Pushctl\PushctlLaravel\Enums\AndroidSemanticStyle;
use Pushctl\PushctlLaravel\Enums\ApnsPriority;
use Pushctl\PushctlLaravel\Enums\ApnsPushType;
use Pushctl\PushctlLaravel\Enums\EditChoicesBeforeSending;
use Pushctl\PushctlLaravel\Enums\FcmNotificationProxy;
use Pushctl\PushctlLaravel\Enums\FcmPriority;
use Pushctl\PushctlLaravel\Enums\IosInterruptionLevel;
use Pushctl\PushctlLaravel\Enums\NotificationPriority;
use Pushctl\PushctlLaravel\Messages\Android\Metric;
use Pushctl\PushctlLaravel\Messages\Android\Person;
use Pushctl\PushctlLaravel\Messages\Android\Styles\CallStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\MessagingStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\MetricStyle;
use Pushctl\PushctlLaravel\Messages\Android\Styles\ProgressStyle;
use Pushctl\PushctlLaravel\Messages\AndroidOptions;
use Pushctl\PushctlLaravel\Messages\Button;
use Pushctl\PushctlLaravel\Messages\IosAttachment;
use Pushctl\PushctlLaravel\Messages\IosOptions;
use Pushctl\PushctlLaravel\Messages\PushctlMessage;

/*
 * Every request body below is a payload the Pushctl API accepts. Each test
 * rebuilds it with the fluent builder to prove the SDK covers the API.
 */

const EXAMPLE_IMAGE = 'https://pushctl.com/apple-touch-icon.png';
const EXAMPLE_URL = 'https://pushctl.com/';

describe('shared options', function () {
    it('builds a basic tracked notification', function () {
        expect(PushctlMessage::create('Pushctl API test', 'Android basic notification')->onlyAndroid()->highPriority()->ttl(300))
            ->toMatchRequest('{
                "notification": {"title": "Pushctl API test", "body": "Android basic notification"},
                "options": {"platforms": ["android"], "priority": "high", "ttl": 300}
            }');
    });

    it('builds rich content with typed data, localization, and a collapse ID', function () {
        $message = PushctlMessage::create('Order ready', 'Your order is ready for pickup.')
            ->imageUrl(EXAMPLE_IMAGE)
            ->actionUrl(EXAMPLE_URL)
            ->data(['order_id' => 123, 'ready' => true, 'items' => ['coffee'], 'pickup' => ['counter' => 2], 'note' => null])
            ->onlyAndroid()
            ->ttl(600)
            ->priority(NotificationPriority::Normal)
            ->collapseId('manual-order-123-2')
            ->translate('en', 'Order ready', 'Pick up at counter 2.')
            ->translate('nl', 'Bestelling klaar', 'Haal je bestelling op bij balie 2.')
            ->defaultLocale('en');

        expect($message)->toMatchRequest('{
            "notification": {
                "title": "Order ready", "body": "Your order is ready for pickup.",
                "image_url": "https://pushctl.com/apple-touch-icon.png", "action_url": "https://pushctl.com/"
            },
            "data": {"order_id": 123, "ready": true, "items": ["coffee"], "pickup": {"counter": 2}, "note": null},
            "options": {
                "platforms": ["android"], "ttl": 600, "priority": "normal", "collapse_id": "manual-order-123-2",
                "localization": {
                    "default_locale": "en",
                    "title": {"en": "Order ready", "nl": "Bestelling klaar"},
                    "body": {"en": "Pick up at counter 2.", "nl": "Haal je bestelling op bij balie 2."}
                }
            }
        }');
    });

    it('builds open, background, and inline reply buttons', function () {
        $message = PushctlMessage::create('Pickup options', 'Tap the notification or expand it to try a button.')
            ->actionUrl(EXAMPLE_URL)
            ->with('order_id', 123)
            ->onlyAndroid()
            ->button(Button::open('view_order', 'View order', EXAMPLE_URL))
            ->button(Button::background('picked_up', 'Picked up')->requiresAuthentication())
            ->button(Button::reply('reply', 'Reply', 'Write a reply', 'Send'));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Pickup options", "body": "Tap the notification or expand it to try a button.", "action_url": "https://pushctl.com/"},
            "data": {"order_id": 123},
            "options": {
                "platforms": ["android"],
                "buttons": [
                    {"id": "view_order", "text": "View order", "behavior": "open", "url": "https://pushctl.com/"},
                    {"id": "picked_up", "text": "Picked up", "behavior": "background", "authentication_required": true},
                    {"id": "reply", "text": "Reply", "behavior": "background", "input": {"placeholder": "Write a reply", "button_text": "Send"}}
                ]
            }
        }');
    });
});

describe('Android', function () {
    it('builds a silent background data message', function () {
        expect(PushctlMessage::silent(['type' => 'refresh_orders', 'order_id' => 123, 'refresh' => true])->onlyAndroid()->ttl(300))
            ->toMatchRequest('{
                "data": {"type": "refresh_orders", "order_id": 123, "refresh": true},
                "options": {"platforms": ["android"], "background": true, "ttl": 300}
            }');
    });

    it('builds platform-only text, channel, icons, sound, vibration, lights, and tray settings', function () {
        $message = PushctlMessage::create()->onlyAndroid()->android(fn (AndroidOptions $android): AndroidOptions => $android
            ->title('Android presentation')
            ->body('Platform-only content with a color, subtitle, and badge count.')
            ->subtitle('Pickup')
            ->ticker('Order ready')
            ->channel('pushctl_default')
            ->largeIcon(EXAMPLE_IMAGE)
            ->image(EXAMPLE_IMAGE)
            ->color('#035A4A', colorized: true)
            ->sound('default')
            ->defaultSound()
            ->vibrate(['0s', '0.25s', '0.15s', '0.25s'])
            ->lights(['red' => 0.1, 'green' => 0.7, 'blue' => 0.4, 'alpha' => 1], '0.5s', '1s')
            ->priority(AndroidNotificationPriority::High)
            ->visibility(AndroidNotificationVisibility::Private)
            ->notificationCount(3)
            ->badgeIconType(AndroidBadgeIconType::Small)
            ->localOnly()
            ->sticky()
            ->showWhen()
            ->eventTime(Carbon::parse('2026-12-01 11:00:00', 'Europe/Amsterdam'))
            ->timeoutAfter(120000)
            ->category(AndroidNotificationCategory::Reminder)
            ->settingsText('Order alerts')
            ->allowSystemGeneratedContextualActions(false));

        expect($message)->toMatchRequest('{
            "options": {
                "platforms": ["android"],
                "android": {
                    "title": "Android presentation",
                    "body": "Platform-only content with a color, subtitle, and badge count.",
                    "subtitle": "Pickup", "ticker": "Order ready", "channel_id": "pushctl_default",
                    "large_icon": "https://pushctl.com/apple-touch-icon.png", "image": "https://pushctl.com/apple-touch-icon.png",
                    "color": "#035A4A", "colorized": true, "sound": "default", "default_sound": true,
                    "default_vibrate_timings": false, "vibrate_timings": ["0s", "0.25s", "0.15s", "0.25s"],
                    "default_light_settings": false,
                    "light_settings": {"color": {"red": 0.1, "green": 0.7, "blue": 0.4, "alpha": 1}, "light_on_duration": "0.5s", "light_off_duration": "1s"},
                    "notification_priority": "PRIORITY_HIGH", "visibility": "PRIVATE", "notification_count": 3,
                    "badge_icon_type": "small", "local_only": true, "sticky": true, "show_when": true,
                    "event_time": "2026-12-01T10:00:00Z", "timeout_after_ms": 120000, "category": "reminder",
                    "settings_text": "Order alerts", "allow_system_generated_contextual_actions": false
                }
            }
        }');
    });

    it('builds bundled string and drawable resources', function () {
        $message = PushctlMessage::create('Android resource fallback', 'Appears when a resource key cannot be resolved.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->titleResource('order_title', ['123'])
                ->bodyResource('order_body', ['counter 2'])
                ->icon('ic_launcher'));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Android resource fallback", "body": "Appears when a resource key cannot be resolved."},
            "options": {
                "platforms": ["android"],
                "android": {"title_loc_key": "order_title", "title_loc_args": ["123"], "body_loc_key": "order_body", "body_loc_args": ["counter 2"], "icon": "ic_launcher"}
            }
        }');
    });

    it('builds an Android button override with preset reply choices', function () {
        $message = PushctlMessage::create('Android reply choices', 'Expand to choose a preset or edit a reply.')
            ->onlyAndroid()
            ->button(Button::open('shared', 'Shared button'))
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->buttons(
                Button::background('preset_reply', 'Choose a reply')
                    ->choices(['On my way', 'Running late'], allowFreeFormInput: false, editBeforeSending: EditChoicesBeforeSending::Disabled)
                    ->semanticAction(AndroidSemanticAction::Reply)
                    ->allowGeneratedReplies(false),
                Button::background('editable_reply', 'Edit a reply')
                    ->choices(['Ready at 18:00'], editBeforeSending: EditChoicesBeforeSending::Enabled)
                    ->semanticAction(AndroidSemanticAction::Reply)
                    ->allowGeneratedReplies(),
                Button::background('archive', 'Archive')
                    ->semanticAction(AndroidSemanticAction::Archive)
                    ->contextual(),
            ));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Android reply choices", "body": "Expand to choose a preset or edit a reply."},
            "options": {
                "platforms": ["android"],
                "buttons": [{"id": "shared", "text": "Shared button", "behavior": "open"}],
                "android": {
                    "buttons": [
                        {
                            "id": "preset_reply", "text": "Choose a reply", "behavior": "background",
                            "input": {"choices": ["On my way", "Running late"], "allow_free_form_input": false, "edit_choices_before_sending": "disabled"},
                            "android": {"semantic_action": "reply", "allow_generated_replies": false}
                        },
                        {
                            "id": "editable_reply", "text": "Edit a reply", "behavior": "background",
                            "input": {"choices": ["Ready at 18:00"], "allow_free_form_input": true, "edit_choices_before_sending": "enabled"},
                            "android": {"semantic_action": "reply", "allow_generated_replies": true}
                        },
                        {"id": "archive", "text": "Archive", "behavior": "background", "android": {"semantic_action": "archive", "contextual": true}}
                    ]
                }
            }
        }');
    });

    it('builds a grouped child and an inbox-style group summary', function () {
        $child = PushctlMessage::create('Packing your order', 'Grouped child notification')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->tag('pickup-child')
                ->id(24101)
                ->group('pickups')
                ->groupAlertBehavior(AndroidGroupAlertBehavior::Summary)
                ->sortKey('01')
                ->onlyAlertOnce());

        $summary = PushctlMessage::create('Pickup summary', 'Expand to see the inbox lines.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->tag('pickup-summary')
                ->id(24100)
                ->group('pickups', summary: true)
                ->groupAlertBehavior(AndroidGroupAlertBehavior::Summary)
                ->inbox(['#123 is packing', '#124 is ready'], 'Recent pickups', "Today's orders"));

        expect($child)->toMatchRequest('{
            "notification": {"title": "Packing your order", "body": "Grouped child notification"},
            "options": {
                "platforms": ["android"],
                "android": {"tag": "pickup-child", "id": 24101, "group": "pickups", "group_alert_behavior": "summary", "sort_key": "01", "only_alert_once": true}
            }
        }')->and($summary)->toMatchRequest('{
            "notification": {"title": "Pickup summary", "body": "Expand to see the inbox lines."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "tag": "pickup-summary", "id": 24100, "group": "pickups", "group_summary": true, "group_alert_behavior": "summary",
                    "style": {"type": "inbox", "title": "Recent pickups", "summary": "Today\'s orders", "lines": ["#123 is packing", "#124 is ready"]}
                }
            }
        }');
    });

    it('builds big text and big picture styles', function () {
        $bigText = PushctlMessage::create('Pickup instructions', 'Expand for details.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->bigText('Enter through the front door.', 'Pickup at counter 2', 'Order #123'));

        $bigPicture = PushctlMessage::create('Picture notification', 'Expand to view the image.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->bigPicture(EXAMPLE_IMAGE, 'Expanded picture', 'Pushctl'));

        expect($bigText)->toMatchRequest('{
            "notification": {"title": "Pickup instructions", "body": "Expand for details."},
            "options": {"platforms": ["android"], "android": {"style": {"type": "big_text", "title": "Pickup at counter 2", "summary": "Order #123", "text": "Enter through the front door."}}}
        }')->and($bigPicture)->toMatchRequest('{
            "notification": {"title": "Picture notification", "body": "Expand to view the image."},
            "options": {"platforms": ["android"], "android": {"style": {"type": "big_picture", "title": "Expanded picture", "summary": "Pushctl", "image": "https://pushctl.com/apple-touch-icon.png"}}}
        }');
    });

    it('builds a messaging style with a conversation bubble', function () {
        $message = PushctlMessage::create('Pickup chat', 'Where can I collect my order?')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->category(AndroidNotificationCategory::Message)
                ->shortcut('pickup-chat')
                ->bubble(desiredHeight: 480, autoExpand: false, suppressNotification: false)
                ->style(MessagingStyle::make(Person::make('You')->key('self'))
                    ->conversationTitle('Pickup chat')
                    ->groupConversation()
                    ->message('Where can I collect my order?', Carbon::parse('2026-12-01T10:00:00Z'), Person::make('Alex')->key('alex')->important())
                    ->message('At counter 2.', '2026-12-01T10:00:10Z')));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Pickup chat", "body": "Where can I collect my order?"},
            "options": {
                "platforms": ["android"],
                "android": {
                    "category": "msg",
                    "shortcut_id": "pickup-chat",
                    "bubble": {"shortcut_id": "pickup-chat", "desired_height": 480, "auto_expand": false, "suppress_notification": false},
                    "style": {
                        "type": "messaging",
                        "person": {"name": "You", "key": "self"},
                        "conversation_title": "Pickup chat",
                        "group_conversation": true,
                        "messages": [
                            {"text": "Where can I collect my order?", "timestamp": "2026-12-01T10:00:00Z", "person": {"name": "Alex", "key": "alex", "important": true}},
                            {"text": "At counter 2.", "timestamp": "2026-12-01T10:00:10Z"}
                        ]
                    }
                }
            }
        }');
    });

    it('builds incoming, ongoing, and screening call styles', function () {
        $alex = Person::make('Alex')->key('alex');

        $incoming = PushctlMessage::create('Incoming call', 'Alex is calling.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->category(AndroidNotificationCategory::Call)
                ->tag('call')
                ->id(24200)
                ->style(CallStyle::incoming($alex)->buttonColors('#008855', '#CC2233')->verification('Pushctl test call')->video(false))
                ->buttons(Button::open('answer', 'Answer'), Button::background('decline', 'Decline')));

        $ongoing = PushctlMessage::create('Ongoing call', 'You are speaking with Alex.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->category(AndroidNotificationCategory::Call)
                ->tag('call')
                ->id(24200)
                ->ongoing()
                ->showWhen()
                ->chronometer()
                ->style(CallStyle::ongoing($alex))
                ->button(Button::background('hang_up', 'Hang up')));

        $screening = PushctlMessage::create('Screening call', 'Decide whether to answer.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->category(AndroidNotificationCategory::Call)
                ->tag('call')
                ->id(24200)
                ->style(CallStyle::screening($alex))
                ->buttons(Button::open('answer', 'Answer'), Button::background('hang_up', 'Hang up')));

        expect($incoming)->toMatchRequest('{
            "notification": {"title": "Incoming call", "body": "Alex is calling."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "category": "call", "tag": "call", "id": 24200,
                    "style": {
                        "type": "call", "kind": "incoming", "person": {"name": "Alex", "key": "alex"},
                        "answer_action": "answer", "decline_action": "decline",
                        "answer_button_color": "#008855", "decline_button_color": "#CC2233",
                        "verification_text": "Pushctl test call", "is_video": false
                    },
                    "buttons": [{"id": "answer", "text": "Answer", "behavior": "open"}, {"id": "decline", "text": "Decline", "behavior": "background"}]
                }
            }
        }')->and($ongoing)->toMatchRequest('{
            "notification": {"title": "Ongoing call", "body": "You are speaking with Alex."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "category": "call", "tag": "call", "id": 24200, "ongoing": true,
                    "show_when": true, "uses_chronometer": true, "chronometer_count_down": false,
                    "style": {"type": "call", "kind": "ongoing", "person": {"name": "Alex", "key": "alex"}, "hang_up_action": "hang_up"},
                    "buttons": [{"id": "hang_up", "text": "Hang up", "behavior": "background"}]
                }
            }
        }')->and($screening)->toMatchRequest('{
            "notification": {"title": "Screening call", "body": "Decide whether to answer."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "category": "call", "tag": "call", "id": 24200,
                    "style": {"type": "call", "kind": "screening", "person": {"name": "Alex", "key": "alex"}, "answer_action": "answer", "hang_up_action": "hang_up"},
                    "buttons": [{"id": "answer", "text": "Answer", "behavior": "open"}, {"id": "hang_up", "text": "Hang up", "behavior": "background"}]
                }
            }
        }');
    });

    it('builds indeterminate and segmented progress', function () {
        $indeterminate = PushctlMessage::create('Preparing order', 'Checking availability…')
            ->onlyAndroid()
            ->indeterminateProgress()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->tag('progress')->id(24300)->ongoing()->silent());

        $segmented = PushctlMessage::create('Preparing order', 'Packing your items.')
            ->onlyAndroid()
            ->progress(60)
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->tag('progress')
                ->id(24300)
                ->onlyAlertOnce()
                ->timeoutAfter(120000)
                ->style(ProgressStyle::make()
                    ->styledByProgress()
                    ->segment(30, '#4CAF50', id: 1)
                    ->segment(50, semanticStyle: AndroidSemanticStyle::Info, id: 2)
                    ->segment(20, id: 3)
                    ->point(30, semanticStyle: AndroidSemanticStyle::Safe, id: 1)
                    ->point(80, '#FF9800', id: 2)));

        expect($indeterminate)->toMatchRequest('{
            "notification": {"title": "Preparing order", "body": "Checking availability…"},
            "options": {
                "platforms": ["android"],
                "android": {"tag": "progress", "id": 24300, "ongoing": true, "silent": true, "progress": {"max": 0, "current": 0, "indeterminate": true}}
            }
        }')->and($segmented)->toMatchRequest('{
            "notification": {"title": "Preparing order", "body": "Packing your items."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "tag": "progress", "id": 24300, "only_alert_once": true, "timeout_after_ms": 120000,
                    "progress": {"max": 100, "current": 60},
                    "style": {
                        "type": "progress", "styled_by_progress": true,
                        "segments": [{"id": 1, "length": 30, "color": "#4CAF50"}, {"id": 2, "length": 50, "semantic_style": "info"}, {"id": 3, "length": 20}],
                        "points": [{"id": 1, "position": 30, "semantic_style": "safe"}, {"id": 2, "position": 80, "color": "#FF9800"}]
                    }
                }
            }
        }');
    });

    it('builds the start, update, and end of a Live Update', function () {
        $start = PushctlMessage::create('Delivery started', 'Your courier is on the way.')
            ->onlyAndroid()
            ->highPriority()
            ->startLiveUpdate('delivery-8392', '15 min')
            ->progress(10)
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->id(24400)->category(AndroidNotificationCategory::Progress)->ongoing());

        $update = PushctlMessage::create('Delivery nearby', 'Your courier is almost there.')
            ->onlyAndroid()
            ->highPriority()
            ->updateLiveUpdate('delivery-8392', '3 min')
            ->progress(80)
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->id(24400)->category(AndroidNotificationCategory::Progress));

        $end = PushctlMessage::create('Delivery complete', 'The Android Live Update is finished.')
            ->onlyAndroid()
            ->highPriority()
            ->endLiveUpdate('delivery-8392')
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->id(24400));

        expect($start)->toMatchRequest('{
            "notification": {"title": "Delivery started", "body": "Your courier is on the way."},
            "options": {
                "platforms": ["android"], "priority": "high",
                "android": {
                    "tag": "delivery-8392", "id": 24400, "category": "progress", "ongoing": true,
                    "progress": {"max": 100, "current": 10},
                    "live_update": {"event": "start", "short_critical_text": "15 min"}
                }
            }
        }')->and($update)->toMatchRequest('{
            "notification": {"title": "Delivery nearby", "body": "Your courier is almost there."},
            "options": {
                "platforms": ["android"], "priority": "high",
                "android": {
                    "tag": "delivery-8392", "id": 24400, "category": "progress", "only_alert_once": true,
                    "progress": {"max": 100, "current": 80},
                    "live_update": {"event": "update", "short_critical_text": "3 min"}
                }
            }
        }')->and($end)->toMatchRequest('{
            "notification": {"title": "Delivery complete", "body": "The Android Live Update is finished."},
            "options": {
                "platforms": ["android"], "priority": "high",
                "android": {"tag": "delivery-8392", "id": 24400, "live_update": {"event": "end"}}
            }
        }');
    });

    it('builds Android 17 metrics, semantic text, and action hints', function () {
        $message = PushctlMessage::create('Workout in progress', 'Distance 2.75 km. Laps 3.')
            ->onlyAndroid()
            ->highPriority()
            ->startLiveUpdate('workout', '2.75 km')
            ->android(fn (AndroidOptions $android): AndroidOptions => $android
                ->id(24500)
                ->category(AndroidNotificationCategory::Workout)
                ->ongoing()
                ->semanticText('Distance ')
                ->semanticText('2.75 km', AndroidSemanticStyle::Safe)
                ->style(MetricStyle::make(
                    Metric::decimal('Distance', 2.75, 'km', minFractionDigits: 2, maxFractionDigits: 2)->semanticStyle(AndroidSemanticStyle::Safe),
                    Metric::integer('Laps', 3)->semanticStyle(AndroidSemanticStyle::Info),
                    Metric::text('Pace', 'Easy')->semanticStyle(AndroidSemanticStyle::Unspecified),
                )->criticalMetric(AndroidCriticalMetric::First))
                ->buttons(
                    Button::background('play_workout', 'Resume')->semanticAction(AndroidSemanticAction::Play)->hints(AndroidActionEmphasisHint::Primary, AndroidActionStyleHint::IconAndText),
                    Button::background('pause_workout', 'Pause')->semanticAction(AndroidSemanticAction::Pause)->hints(AndroidActionEmphasisHint::Secondary, AndroidActionStyleHint::TextOnly),
                    Button::background('stop_workout', 'Stop')->semanticAction(AndroidSemanticAction::Stop)->hints(AndroidActionEmphasisHint::Auto, AndroidActionStyleHint::Auto),
                ));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Workout in progress", "body": "Distance 2.75 km. Laps 3."},
            "options": {
                "platforms": ["android"], "priority": "high",
                "android": {
                    "tag": "workout", "id": 24500, "category": "workout", "ongoing": true,
                    "live_update": {"event": "start", "short_critical_text": "2.75 km"},
                    "semantic_text": [{"text": "Distance "}, {"text": "2.75 km", "semantic_style": "safe"}],
                    "style": {
                        "type": "metric", "critical_metric": 0,
                        "metrics": [
                            {"label": "Distance", "value_type": "decimal", "value": 2.75, "unit": "km", "min_fraction_digits": 2, "max_fraction_digits": 2, "semantic_style": "safe"},
                            {"label": "Laps", "value_type": "integer", "value": 3, "semantic_style": "info"},
                            {"label": "Pace", "value_type": "text", "value": "Easy", "semantic_style": "unspecified"}
                        ]
                    },
                    "buttons": [
                        {"id": "play_workout", "text": "Resume", "behavior": "background", "android": {"semantic_action": "play", "emphasis_hint": "primary", "style_hint": "icon_and_text"}},
                        {"id": "pause_workout", "text": "Pause", "behavior": "background", "android": {"semantic_action": "pause", "emphasis_hint": "secondary", "style_hint": "text_only"}},
                        {"id": "stop_workout", "text": "Stop", "behavior": "background", "android": {"semantic_action": "stop", "emphasis_hint": "auto", "style_hint": "auto"}}
                    ]
                }
            }
        }');
    });

    it('builds metric dates, times, timers, and stopwatches', function () {
        $schedule = PushctlMessage::create('Pickup reservation', 'Pickup time and countdown.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->style(MetricStyle::make(
                Metric::date('Pickup date', Carbon::parse('2026-12-01'))->format(AndroidMetricFormat::ShortDate),
                Metric::time('Pickup time', '18:00'),
                Metric::timer('Remaining', Carbon::parse('2026-12-01 18:00:00', 'Europe/Amsterdam'))->format(AndroidMetricFormat::Adaptive)->semanticStyle(AndroidSemanticStyle::Caution),
            )->criticalMetric(AndroidCriticalMetric::Third)));

        $timers = PushctlMessage::create('Workout timers', 'Running and paused timers.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->style(MetricStyle::make(
                Metric::stopwatch('Elapsed', '2026-12-01T10:00:00Z')->format(AndroidMetricFormat::Chronometer),
                Metric::pausedTimer('Rest remaining', 45000)->format(AndroidMetricFormat::Adaptive),
                Metric::pausedStopwatch('Last lap', 125000)->format(AndroidMetricFormat::Chronometer),
            )->criticalMetric(AndroidCriticalMetric::Disabled)));

        expect($schedule)->toMatchRequest('{
            "notification": {"title": "Pickup reservation", "body": "Pickup time and countdown."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "style": {
                        "type": "metric", "critical_metric": 2,
                        "metrics": [
                            {"label": "Pickup date", "value_type": "date", "value": "2026-12-01", "format": "short_date"},
                            {"label": "Pickup time", "value_type": "time", "value": "18:00"},
                            {"label": "Remaining", "value_type": "timer", "value": "2026-12-01T17:00:00Z", "format": "adaptive", "semantic_style": "caution"}
                        ]
                    }
                }
            }
        }')->and($timers)->toMatchRequest('{
            "notification": {"title": "Workout timers", "body": "Running and paused timers."},
            "options": {
                "platforms": ["android"],
                "android": {
                    "style": {
                        "type": "metric", "critical_metric": -1,
                        "metrics": [
                            {"label": "Elapsed", "value_type": "stopwatch", "value": "2026-12-01T10:00:00Z", "format": "chronometer"},
                            {"label": "Rest remaining", "value_type": "paused_timer", "value": 45000, "format": "adaptive"},
                            {"label": "Last lap", "value_type": "paused_stopwatch", "value": 125000, "format": "chronometer"}
                        ]
                    }
                }
            }
        }');
    });
});

describe('Firebase', function () {
    it('builds an FCM v1 data-only message with native transport options', function () {
        $message = PushctlMessage::silent(['refresh' => true])->onlyAndroid()->fcm([
            'data' => ['source' => 'manual_http'],
            'android' => [
                'priority' => FcmPriority::Normal, 'ttl' => '300s', 'collapse_key' => 'manual-fcm-sync',
                'direct_boot_ok' => true, 'data' => ['sync_type' => 'orders'],
                'fcm_options' => ['analytics_label' => 'manual_fcm_sync'],
            ],
        ]);

        expect($message)->toMatchRequest('{
            "data": {"refresh": true},
            "options": {
                "platforms": ["android"], "background": true,
                "fcm": {
                    "data": {"source": "manual_http"},
                    "android": {
                        "priority": "NORMAL", "ttl": "300s", "collapse_key": "manual-fcm-sync",
                        "direct_boot_ok": true, "data": {"sync_type": "orders"},
                        "fcm_options": {"analytics_label": "manual_fcm_sync"}
                    }
                }
            }
        }');
    });

    it('builds a Firebase-presented notification with Android display overrides', function () {
        $message = PushctlMessage::create('FCM v1 fallback', 'Tracked notification')->onlyAndroid()->fcm([
            'notification' => ['title' => 'FCM v1 presentation', 'body' => 'Shown by Firebase in the background.', 'image' => EXAMPLE_IMAGE],
            'fcm_options' => ['analytics_label' => 'manual_fcm_display'],
            'android' => [
                'priority' => FcmPriority::High,
                'notification' => [
                    'channel_id' => 'pushctl_default',
                    'notification_priority' => AndroidNotificationPriority::High,
                    'visibility' => AndroidNotificationVisibility::Public,
                    'proxy' => FcmNotificationProxy::Deny,
                ],
            ],
        ]);

        expect($message)->toMatchRequest('{
            "notification": {"title": "FCM v1 fallback", "body": "Tracked notification"},
            "options": {
                "platforms": ["android"],
                "fcm": {
                    "notification": {"title": "FCM v1 presentation", "body": "Shown by Firebase in the background.", "image": "https://pushctl.com/apple-touch-icon.png"},
                    "fcm_options": {"analytics_label": "manual_fcm_display"},
                    "android": {
                        "priority": "HIGH",
                        "notification": {"channel_id": "pushctl_default", "notification_priority": "PRIORITY_HIGH", "visibility": "PUBLIC", "proxy": "DENY"}
                    }
                }
            }
        }');
    });

    it('builds FCM v2 preview remote notifications and background sync', function () {
        $remote = PushctlMessage::create('FCM v2 mutable notification', 'Replaces the preceding notification.')
            ->onlyAndroid()
            ->android(fn (AndroidOptions $android): AndroidOptions => $android->tag('fcm-v2')->id(24600)->subtitle('Pushctl preview adapter'))
            ->fcm(['android_v2' => ['ttl' => '300s', 'remote_notification' => [
                'mutable_content' => true,
                'use_as_v1_data_message' => true,
                'notification' => ['tag' => 'fcm-v2', 'id' => 24600, 'channel_id' => 'pushctl_default', 'image' => EXAMPLE_IMAGE],
            ]]]);

        $backgroundSync = PushctlMessage::silent(['type' => 'refresh_orders', 'order_id' => 123])
            ->onlyAndroid()
            ->fcm(['android_v2' => ['background_sync' => new stdClass, 'ttl' => '300s']]);

        expect($remote)->toMatchRequest('{
            "notification": {"title": "FCM v2 mutable notification", "body": "Replaces the preceding notification."},
            "options": {
                "platforms": ["android"],
                "android": {"tag": "fcm-v2", "id": 24600, "subtitle": "Pushctl preview adapter"},
                "fcm": {
                    "android_v2": {
                        "ttl": "300s",
                        "remote_notification": {
                            "mutable_content": true,
                            "use_as_v1_data_message": true,
                            "notification": {"tag": "fcm-v2", "id": 24600, "channel_id": "pushctl_default", "image": "https://pushctl.com/apple-touch-icon.png"}
                        }
                    }
                }
            }
        }')->and($backgroundSync)->toMatchRequest('{
            "data": {"type": "refresh_orders", "order_id": 123},
            "options": {"platforms": ["android"], "background": true, "fcm": {"android_v2": {"background_sync": {}, "ttl": "300s"}}}
        }');
    });

    it('builds iOS alerts and silent updates delivered through Firebase', function () {
        $alert = PushctlMessage::create('iOS alert via Firebase', 'Check the image and delivery result.')
            ->onlyIos()
            ->viaFirebaseOnIos()
            ->fcm([
                'data' => ['source' => 'manual_http'],
                'apns' => [
                    'headers' => ['apns-push-type' => ApnsPushType::Alert, 'apns-priority' => ApnsPriority::Immediate],
                    'payload' => ['aps' => ['mutable-content' => 1, 'thread-id' => 'manual-ios-fcm']],
                    'fcm_options' => ['analytics_label' => 'manual_ios_fcm', 'image' => EXAMPLE_IMAGE],
                ],
            ]);

        $silent = PushctlMessage::silent(['type' => 'refresh_orders'])
            ->onlyIos()
            ->viaFirebaseOnIos()
            ->fcm(['apns' => [
                'headers' => ['apns-push-type' => ApnsPushType::Background, 'apns-priority' => ApnsPriority::Normal],
                'payload' => ['aps' => ['content-available' => 1]],
            ]]);

        expect($alert)->toMatchRequest('{
            "notification": {"title": "iOS alert via Firebase", "body": "Check the image and delivery result."},
            "options": {
                "platforms": ["ios"], "ios_transport": "fcm",
                "fcm": {
                    "data": {"source": "manual_http"},
                    "apns": {
                        "headers": {"apns-push-type": "alert", "apns-priority": "10"},
                        "payload": {"aps": {"mutable-content": 1, "thread-id": "manual-ios-fcm"}},
                        "fcm_options": {"analytics_label": "manual_ios_fcm", "image": "https://pushctl.com/apple-touch-icon.png"}
                    }
                }
            }
        }')->and($silent)->toMatchRequest('{
            "data": {"type": "refresh_orders"},
            "options": {
                "platforms": ["ios"], "ios_transport": "fcm", "background": true,
                "fcm": {"apns": {"headers": {"apns-push-type": "background", "apns-priority": "5"}, "payload": {"aps": {"content-available": 1}}}}
            }
        }');
    });
});

describe('iOS', function () {
    it('builds an alert with badge, sound, thread, time-sensitive interruption, and Focus', function () {
        $message = PushctlMessage::create()->onlyIos()->ios(fn (IosOptions $ios): IosOptions => $ios
            ->title('Order ready')
            ->subtitle('Pickup at the front desk')
            ->body('Bring your order number.')
            ->badge(3)
            ->sound('default')
            ->threadId('manual-pickup')
            ->targetContentId('order-123')
            ->timeSensitive()
            ->relevanceScore(0.8)
            ->filterCriteria('orders'));

        expect($message)->toMatchRequest('{
            "options": {
                "platforms": ["ios"],
                "ios": {
                    "aps": {
                        "alert": {"title": "Order ready", "subtitle": "Pickup at the front desk", "body": "Bring your order number."},
                        "badge": 3, "sound": "default", "thread-id": "manual-pickup", "target-content-id": "order-123",
                        "interruption-level": "time-sensitive", "relevance-score": 0.8, "filter-criteria": "orders"
                    }
                }
            }
        }');
    });

    it('builds bundled localization and a registered category', function () {
        $message = PushctlMessage::create()->onlyIos()->ios(fn (IosOptions $ios): IosOptions => $ios
            ->titleResource('ORDER_TITLE', ['123'])
            ->bodyResource('ORDER_BODY', ['counter 2'])
            ->category('ORDER_READY')
            ->interruptionLevel(IosInterruptionLevel::Active));

        expect($message)->toMatchRequest('{
            "options": {
                "platforms": ["ios"],
                "ios": {
                    "aps": {
                        "alert": {"title-loc-key": "ORDER_TITLE", "title-loc-args": ["123"], "loc-key": "ORDER_BODY", "loc-args": ["counter 2"]},
                        "category": "ORDER_READY", "interruption-level": "active"
                    }
                }
            }
        }');
    });

    it('builds extension attachments and per-message buttons', function () {
        $message = PushctlMessage::create('Pickup photo', 'Expand for the attachment and actions.')
            ->with('order_id', 123)
            ->onlyIos()
            ->ios(fn (IosOptions $ios): IosOptions => $ios
                ->mutableContent()
                ->threadId('manual-pickup')
                ->attachment(new IosAttachment(EXAMPLE_IMAGE, id: 'pickup-photo', typeHint: 'public.png', thumbnailHidden: false, thumbnailClippingRect: ['x' => 0, 'y' => 0, 'width' => 1, 'height' => 1]))
                ->buttons(
                    Button::open('view_pickup', 'View pickup', EXAMPLE_URL)->icon('sf:photo'),
                    Button::reply('reply_pickup', 'Reply', 'Write a reply', 'Send'),
                    Button::background('skip_pickup', 'Skip')->destructive()->requiresAuthentication(),
                ));

        expect($message)->toMatchRequest('{
            "notification": {"title": "Pickup photo", "body": "Expand for the attachment and actions."},
            "data": {"order_id": 123},
            "options": {
                "platforms": ["ios"],
                "ios": {
                    "aps": {"mutable-content": 1, "thread-id": "manual-pickup"},
                    "attachments": [{
                        "id": "pickup-photo", "url": "https://pushctl.com/apple-touch-icon.png", "type_hint": "public.png",
                        "thumbnail_hidden": false, "thumbnail_clipping_rect": {"x": 0, "y": 0, "width": 1, "height": 1}
                    }],
                    "buttons": [
                        {"id": "view_pickup", "text": "View pickup", "icon": "sf:photo", "behavior": "open", "url": "https://pushctl.com/"},
                        {"id": "reply_pickup", "text": "Reply", "behavior": "background", "input": {"placeholder": "Write a reply", "button_text": "Send"}},
                        {"id": "skip_pickup", "text": "Skip", "behavior": "background", "destructive": true, "authentication_required": true}
                    ]
                }
            }
        }');
    });

    it('builds native APNs headers and a payload override', function () {
        $message = PushctlMessage::create()->onlyIos()->apns(
            headers: ['apns-push-type' => ApnsPushType::Alert, 'apns-priority' => ApnsPriority::Normal, 'apns-expiration' => 0, 'apns-collapse-id' => 'manual-ios-alert'],
            payload: ['aps' => ['alert' => 'Native APNs alert payload', 'interruption-level' => IosInterruptionLevel::Passive], 'order_id' => 123],
        );

        expect($message)->toMatchRequest('{
            "options": {
                "platforms": ["ios"],
                "apns": {
                    "headers": {"apns-push-type": "alert", "apns-priority": 5, "apns-expiration": 0, "apns-collapse-id": "manual-ios-alert"},
                    "payload": {"aps": {"alert": "Native APNs alert payload", "interruption-level": "passive"}, "order_id": 123}
                }
            }
        }');
    });

    it('clears the badge without an alert', function () {
        expect(PushctlMessage::create()->onlyIos()->ios(fn (IosOptions $ios): IosOptions => $ios->clearBadge()))
            ->toMatchRequest('{"options": {"platforms": ["ios"], "ios": {"aps": {"badge": 0}}}}');
    });

    it('builds a critical alert', function () {
        $message = PushctlMessage::create()->onlyIos()->ios(fn (IosOptions $ios): IosOptions => $ios
            ->pushType(ApnsPushType::Alert)
            ->apnsPriority(ApnsPriority::Immediate)
            ->title('Critical alert test')
            ->body('Manual Pushctl test.')
            ->critical(volume: 0.2));

        expect($message)->toMatchRequest('{
            "options": {
                "platforms": ["ios"],
                "ios": {
                    "headers": {"apns-push-type": "alert", "apns-priority": 10},
                    "aps": {
                        "alert": {"title": "Critical alert test", "body": "Manual Pushctl test."},
                        "interruption-level": "critical", "sound": {"critical": 1, "name": "default", "volume": 0.2}
                    }
                }
            }
        }');
    });

    it('builds a silent background update', function () {
        $message = PushctlMessage::silent(['type' => 'refresh_orders', 'order_id' => 123])
            ->onlyIos()
            ->ttl(300)
            ->apns(headers: ['apns-push-type' => ApnsPushType::Background, 'apns-priority' => ApnsPriority::Normal], payload: ['aps' => ['content-available' => 1]]);

        expect($message)->toMatchRequest('{
            "data": {"type": "refresh_orders", "order_id": 123},
            "options": {
                "platforms": ["ios"], "background": true, "ttl": 300,
                "apns": {"headers": {"apns-push-type": "background", "apns-priority": 5}, "payload": {"aps": {"content-available": 1}}}
            }
        }');
    });
});
