<?php

namespace App\Models;

use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    protected $fillable = [
        'clinic_id',
        'name',
        'specialty',
        'token_prefix',
        'avg_consultation_minutes',
        'is_available_today',
        'is_active',
    ];

    protected $attributes = [
        'avg_consultation_minutes' => 10,
        'is_available_today' => true,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'avg_consultation_minutes' => 'integer',
            'is_available_today' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** @return HasMany<QueueEntry, $this> */
    public function queueEntries(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }
}
