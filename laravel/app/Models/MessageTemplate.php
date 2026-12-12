<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use Database\Factories\MessageTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The editable wording of one automatic patient message, per clinic and channel. */
class MessageTemplate extends Model
{
    /** @use HasFactory<MessageTemplateFactory> */
    use HasFactory;

    public const PLACEHOLDERS = ['{clinic}', '{token}', '{doctor}', '{position}', '{wait}', '{now_serving}', '{link}'];

    /** Channels a patient can choose; push reuses the SMS wording. */
    public const CHANNELS = [NotificationChannel::SMS, NotificationChannel::WHATSAPP];

    public const DEFAULTS = [
        'JOINED' => '{clinic}: Your token is {token} for {doctor}. You are {position} in line. Est. wait {wait}. Track live: {link}',
        'APPROACHING' => '{clinic}: Your turn is approaching. Token {token} is now {position} in line. Please return to the clinic.',
        'CALLED' => "{clinic}: Token {token}, please proceed to {doctor}'s room now.",
        'SKIPPED' => '{clinic}: Token {token} was skipped because you were not present. Please contact reception.',
        'RECALLED' => '{clinic}: Token {token} has been added back to the queue. You are {position} in line.',
        'CANCELLED' => '{clinic}: Token {token} has been cancelled. Thank you.',
    ];

    /** WhatsApp has room for more: bold token and a pointer to the QR code on the token page. */
    public const WHATSAPP_DEFAULTS = [
        'JOINED' => "{clinic}: Your token is *{token}* for {doctor}. You are {position} in line. Est. wait {wait}.\n\nYour QR code and live position: {link}\nShow the QR code at reception when you arrive.",
    ];

    protected $fillable = ['clinic_id', 'type', 'channel', 'body', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'channel' => NotificationChannel::class,
            'is_active' => 'boolean',
        ];
    }

    public static function defaultBody(NotificationType $type, NotificationChannel $channel = NotificationChannel::SMS): string
    {
        if ($channel === NotificationChannel::WHATSAPP && isset(self::WHATSAPP_DEFAULTS[$type->value])) {
            return self::WHATSAPP_DEFAULTS[$type->value];
        }

        return self::DEFAULTS[$type->value] ?? throw new \LogicException("No default template for {$type->value}.");
    }

    /** @return list<array{type: string, channel: string, body: string}> */
    public static function defaultRows(): array
    {
        $rows = [];
        foreach (array_keys(self::DEFAULTS) as $type) {
            foreach (self::CHANNELS as $channel) {
                $rows[] = ['type' => $type, 'channel' => $channel->value, 'body' => self::defaultBody(NotificationType::from($type), $channel)];
            }
        }

        return $rows;
    }

    /** Adds any missing default templates; existing (possibly edited) ones are left alone. */
    public static function createDefaultsFor(Clinic $clinic): void
    {
        foreach (self::defaultRows() as $row) {
            static::firstOrCreate(
                ['clinic_id' => $clinic->id, 'type' => $row['type'], 'channel' => $row['channel']],
                ['body' => $row['body']],
            );
        }
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
