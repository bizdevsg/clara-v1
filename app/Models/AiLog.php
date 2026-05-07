<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'incoming_message',
        'ai_reply',
        'model',
        'tokens',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tokens' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
