<?php

use App\Models\AiSetting;
use App\Models\ExtensionToken;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('generate reply endpoint requires a valid extension token', function () {
    $this->postJson('/api/generate-reply', [
        'message' => 'Halo',
        'conversation' => [],
    ])
        ->assertUnauthorized()
        ->assertJson([
            'success' => false,
        ]);
});

test('generate reply endpoint returns an ai suggestion and stores a log', function () {
    AiSetting::current()->update([
        'openai_api_key' => 'test-openai-key',
        'ai_model' => 'gpt-4o-mini',
        'system_prompt' => 'Be concise and helpful.',
        'temperature' => 0.6,
        'max_tokens' => 180,
    ]);

    $plainTextToken = 'sgt_test_valid_token';

    ExtensionToken::query()->create([
        'name' => 'Test extension',
        'token' => hash('sha256', $plainTextToken),
        'is_active' => true,
    ]);

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'model' => 'gpt-4o-mini',
            'usage' => [
                'total_tokens' => 123,
            ],
            'choices' => [
                [
                    'message' => [
                        'content' => 'Balas saja: "Siap, nanti saya cek dulu ya."',
                    ],
                ],
            ],
        ]),
    ]);

    $response = $this
        ->withToken($plainTextToken)
        ->postJson('/api/generate-reply', [
            'message' => 'Tolong balas chat ini',
            'conversation' => [
                ['role' => 'user', 'content' => 'Bisa kirim update hari ini?'],
                ['role' => 'assistant', 'content' => 'Tentu, saya cek dulu.'],
            ],
        ]);

    $response->assertOk()->assertJson([
        'success' => true,
        'reply' => 'Balas saja: "Siap, nanti saya cek dulu ya."',
        'model' => 'gpt-4o-mini',
        'tokens' => 123,
    ]);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/chat/completions'));

    $this->assertDatabaseHas('ai_logs', [
        'incoming_message' => 'Tolong balas chat ini',
        'ai_reply' => 'Balas saja: "Siap, nanti saya cek dulu ya."',
        'model' => 'gpt-4o-mini',
        'tokens' => 123,
    ]);
});

test('generate reply endpoint rejects inactive tokens', function () {
    ExtensionToken::query()->create([
        'name' => 'Inactive extension',
        'token' => hash('sha256', 'sgt_inactive'),
        'is_active' => false,
    ]);

    $this->withToken('sgt_inactive')
        ->postJson('/api/generate-reply', [
            'message' => 'Halo',
        ])
        ->assertUnauthorized();
});
