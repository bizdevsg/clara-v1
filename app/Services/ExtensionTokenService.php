<?php

namespace App\Services;

use App\Models\ExtensionToken;
use Illuminate\Support\Str;

class ExtensionTokenService
{
    /**
     * @return array{token: ExtensionToken, plain_text_token: string}
     */
    public function create(string $name): array
    {
        $plainTextToken = 'sgt_'.Str::random(48);

        $token = ExtensionToken::query()->create([
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'is_active' => true,
        ]);

        return [
            'token' => $token,
            'plain_text_token' => $plainTextToken,
        ];
    }
}
