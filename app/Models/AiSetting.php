<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    protected $fillable = [
        'openai_api_key',
        'ai_model',
        'system_prompt',
        'temperature',
        'max_tokens',
    ];

    protected function casts(): array
    {
        return [
            'openai_api_key' => 'encrypted',
            'temperature' => 'float',
            'max_tokens' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'ai_model' => config('ai.defaults.model'),
                'system_prompt' => config('ai.defaults.system_prompt'),
                'temperature' => config('ai.defaults.temperature'),
                'max_tokens' => config('ai.defaults.max_tokens'),
            ],
        );
    }
}
