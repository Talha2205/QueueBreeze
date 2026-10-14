<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\QueueEntryFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class QueueEntry extends Model
{
    /** @use HasFactory<QueueEntryFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'token_number',
        'sequence',
        'queue_date',
        'patient_name',
        'patient_phone',
        'notification_channel',
        'fcm_token',
        'source',
        'is_priority',
        'priority_reason',
        'priority_marked_by',
        'status',
        'checked_in',
        'checked_in_at',
        'joined_at',
        'called_at',
        'started_at',
        'completed_at',
        'skipped_at',
        'approaching_notified',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'WAITING',
        'is_priority' => false,
        'checked_in' => false,
        'approaching_notified' => false,
        'sort_order' => 0,
    ];

    protected $hidden = ['fcm_token'];

    protected static function booted(): void
    {
        static::creating(function (QueueEntry $entry): void {
            $entry->public_id ??= bin2hex(random_bytes(20));
        });
    }

    protected function casts(): array
    {
        return [
            'notification_channel' => NotificationChannel::class,
            'source' => QueueSource::class,
            'status' => QueueStatus::class,
            'is_priority' => 'boolean',
            'checked_in' => 'boolean',
            'approaching_notified' => 'boolean',
            'sequence' => 'integer',
            'sort_order' => 'integer',
            'checked_in_at' => 'immutable_datetime',
            'joined_at' => 'immutable_datetime',
            'called_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'skipped_at' => 'immutable_datetime',
        ];
    }

    /** Stored as a plain Y-m-d string so equality lookups behave the same on SQLite and MySQL. */
    protected function queueDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : CarbonImmutable::parse($value)->startOfDay(),
            set: fn (mixed $value) => CarbonImmutable::parse($value)->toDateString(),
        );
    }

    /** @return Collection<int, QueueEntry> the doctor's line for a day (WAITING and CALLED), in order */
    public static function queuedFor(Doctor $doctor, CarbonInterface $date): Collection
    {
        return static::where('doctor_id', $doctor->id)
            ->where('queue_date', $date->toDateString())
            ->whereIn('status', [QueueStatus::WAITING, QueueStatus::CALLED])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public static function inProgressFor(Doctor $doctor, CarbonInterface $date): ?QueueEntry
    {
        return static::where('doctor_id', $doctor->id)
            ->where('queue_date', $date->toDateString())
            ->where('status', QueueStatus::IN_PROGRESS)
            ->first();
    }

    public function routeNotificationForTwilio(): ?string
    {
        return $this->patient_phone;
    }

    public function routeNotificationForFcm(): ?string
    {
        return $this->fcm_token;
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function priorityMarkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'priority_marked_by');
    }

    /** @return HasMany<QueueEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(QueueEvent::class);
    }

    /** @return HasMany<NotificationLog, $this> */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }
}
