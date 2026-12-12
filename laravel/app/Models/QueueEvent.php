<?php

namespace App\Models;

use App\Enums\QueueAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['queue_entry_id', 'action', 'user_id'];

    protected function casts(): array
    {
        return [
            'action' => QueueAction::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<QueueEntry, $this> */
    public function queueEntry(): BelongsTo
    {
        return $this->belongsTo(QueueEntry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
