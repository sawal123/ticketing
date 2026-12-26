<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantAiConversation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uid',
        'user_uid',
        'title',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(TenantAiMessage::class, 'conversation_id')->orderBy('id');
    }
}
