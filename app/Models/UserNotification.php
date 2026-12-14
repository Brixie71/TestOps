<?php

namespace App\Models;

use Database\Factories\UserNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One in-app notification for one recipient.
 *
 * Created alongside the email delivery record but owned by the recipient:
 * read_at marks the moment the recipient opened it and is the only mutable
 * column. The bell, its unread badge and the detail modal all read this model.
 */
#[Fillable([
    'user_id',
    'type',
    'title',
    'body',
    'url',
    'data',
    'read_at',
])]
class UserNotification extends Model
{
    /** @use HasFactory<UserNotificationFactory> */
    use HasFactory;

    /**
     * The model does not use an updated_at column; only read_at changes.
     */
    public const UPDATED_AT = null;

    /**
     * Get the recipient.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Notifications the recipient has not opened yet.
     */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * Notifications the recipient has already opened.
     */
    public function scopeRead(Builder $query): void
    {
        $query->whereNotNull('read_at');
    }

    /**
     * Mark this notification as read. Repeated calls keep the first timestamp.
     */
    public function markAsRead(): void
    {
        if ($this->read_at !== null) {
            return;
        }

        $this->forceFill(['read_at' => now()])->save();
    }

    /**
     * Whether the recipient has not opened this notification yet.
     */
    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
