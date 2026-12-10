<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatConversation extends Model
{
    protected $fillable = [
        'user_id',
        'guest_token',
        'guest_name',
        'guest_email',
        'last_message_at',
        'unread_admin_count',
        'unread_user_count',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'unread_admin_count' => 'integer',
        'unread_user_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class, 'conversation_id')->latestOfMany('id');
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->user) {
            return (string) $this->user->name;
        }

        if (!empty($this->guest_name)) {
            return (string) $this->guest_name;
        }

        return 'Khách #' . $this->id;
    }
}
