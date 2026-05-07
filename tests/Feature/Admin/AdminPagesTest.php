<?php

use App\Models\User;

test('guests are redirected from protected admin pages', function () {
    foreach ([
        route('dashboard'),
        route('ai-settings.index'),
        route('extension-tokens.index'),
        route('ai-logs.index'),
    ] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

test('authenticated users can access protected admin pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    foreach ([
        route('dashboard'),
        route('ai-settings.index'),
        route('extension-tokens.index'),
        route('ai-logs.index'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
