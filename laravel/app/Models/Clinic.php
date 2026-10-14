<?php

namespace App\Models;

use App\Enums\NotificationMode;
use App\Enums\PriorityRule;
use App\Enums\RecallPlacement;
use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'address',
        'phone',
        'country',
        'is_active',
        'notify_threshold',
        'priority_rule',
        'priority_after_n',
        'recall_placement',
        'prefer_checked_in',
        'wait_range_buffer_percent',
        'notification_mode',
        'whatsapp_desktop',
    ];

    protected $attributes = [
        'is_active' => true,
        'country' => 'PK',
        'notify_threshold' => 3,
        'priority_rule' => 'NEXT_IN_LINE',
        'priority_after_n' => 3,
        'recall_placement' => 'FRONT',
        'prefer_checked_in' => true,
        'wait_range_buffer_percent' => 25,
        'notification_mode' => 'log',
        'whatsapp_desktop' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'notify_threshold' => 'integer',
            'priority_rule' => PriorityRule::class,
            'priority_after_n' => 'integer',
            'recall_placement' => RecallPlacement::class,
            'prefer_checked_in' => 'boolean',
            'wait_range_buffer_percent' => 'integer',
            'notification_mode' => NotificationMode::class,
            'whatsapp_desktop' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (Clinic $clinic) => MessageTemplate::createDefaultsFor($clinic));
    }

    /** Builds a slug from the name that no other clinic uses yet. */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'clinic';
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<QueueEntry, $this> */
    public function queueEntries(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }

    /** @return HasMany<MessageTemplate, $this> */
    public function messageTemplates(): HasMany
    {
        return $this->hasMany(MessageTemplate::class);
    }

    /** @return HasMany<NotificationLog, $this> */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }
}
