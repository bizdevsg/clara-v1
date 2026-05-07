<?php

use App\Models\AiSetting;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('AI Settings')] class extends Component {
    public string $openaiApiKey = '';
    public string $aiModel = '';
    public string $systemPrompt = '';
    public string $temperature = '0.7';
    public string $maxTokens = '300';
    public bool $hasStoredApiKey = false;

    public function mount(): void
    {
        $settings = AiSetting::current();

        $this->aiModel = (string) ($settings->ai_model ?: config('ai.defaults.model'));
        $this->systemPrompt = (string) ($settings->system_prompt ?: config('ai.defaults.system_prompt'));
        $this->temperature = (string) ($settings->temperature ?? config('ai.defaults.temperature'));
        $this->maxTokens = (string) ($settings->max_tokens ?? config('ai.defaults.max_tokens'));
        $this->hasStoredApiKey = filled($settings->openai_api_key);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'openaiApiKey' => ['nullable', 'string', 'max:500'],
            'aiModel' => ['required', 'string', 'max:255'],
            'systemPrompt' => ['required', 'string', 'max:20000'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'maxTokens' => ['required', 'integer', 'min:1', 'max:4096'],
        ]);

        $settings = AiSetting::current();

        $settings->fill([
            'ai_model' => trim($validated['aiModel']),
            'system_prompt' => trim($validated['systemPrompt']),
            'temperature' => (float) $validated['temperature'],
            'max_tokens' => (int) $validated['maxTokens'],
        ]);

        if (trim($validated['openaiApiKey']) !== '') {
            $settings->openai_api_key = trim($validated['openaiApiKey']);
            $this->hasStoredApiKey = true;
            $this->openaiApiKey = '';
        }

        $settings->save();

        Flux::toast(variant: 'success', text: __('AI settings updated.'));
    }

    public function clearApiKey(): void
    {
        $settings = AiSetting::current();
        $settings->update([
            'openai_api_key' => null,
        ]);

        $this->openaiApiKey = '';
        $this->hasStoredApiKey = false;

        Flux::toast(variant: 'success', text: __('Stored API key cleared.'));
    }
}; ?>

<div class="min-h-full bg-[radial-gradient(circle_at_top_left,_rgba(14,165,233,0.12),_transparent_24%),radial-gradient(circle_at_80%_0%,_rgba(16,185,129,0.1),_transparent_20%),linear-gradient(180deg,_rgba(9,9,11,0)_0%,_rgba(9,9,11,0.92)_100%)] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <x-admin.panel title="AI configuration" description="Simpan credential dan parameter model untuk request dari browser extension. API key tidak pernah ditampilkan kembali ke frontend.">
            <form wire:submit="save" class="grid gap-6">
                <div class="grid gap-6 lg:grid-cols-2">
                    <flux:field>
                        <flux:label>OpenAI API key</flux:label>
                        <flux:input
                            wire:model="openaiApiKey"
                            type="password"
                            placeholder="{{ $hasStoredApiKey ? 'Stored securely. Leave blank to keep current key.' : 'sk-...' }}"
                            autocomplete="off"
                        />
                        <flux:description>Disimpan terenkripsi di database. Kosongkan field ini jika tidak ingin mengganti key yang tersimpan.</flux:description>
                        <flux:error name="openaiApiKey" />
                    </flux:field>

                    <flux:field>
                        <flux:label>AI model</flux:label>
                        <flux:input wire:model="aiModel" type="text" placeholder="gpt-4o-mini" />
                        <flux:description>Model default yang dipakai oleh endpoint reply generation.</flux:description>
                        <flux:error name="aiModel" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label>System prompt</flux:label>
                    <flux:textarea wire:model="systemPrompt" rows="10" />
                    <flux:description>Instruksi global untuk menjaga gaya dan batasan output AI recommendation.</flux:description>
                    <flux:error name="systemPrompt" />
                </flux:field>

                <div class="grid gap-6 lg:grid-cols-2">
                    <flux:field>
                        <flux:label>Temperature</flux:label>
                        <flux:input wire:model="temperature" type="number" min="0" max="2" step="0.1" />
                        <flux:description>Kontrol variasi output. Semakin rendah, jawaban makin konsisten.</flux:description>
                        <flux:error name="temperature" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Max tokens</flux:label>
                        <flux:input wire:model="maxTokens" type="number" min="1" max="4096" step="1" />
                        <flux:description>Batas output token per request agar biaya dan panjang reply tetap terkendali.</flux:description>
                        <flux:error name="maxTokens" />
                    </flux:field>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <flux:button type="submit" variant="primary">Save settings</flux:button>

                    @if ($hasStoredApiKey)
                        <flux:button type="button" variant="ghost" wire:click="clearApiKey">Clear stored API key</flux:button>
                    @endif
                </div>
            </form>
        </x-admin.panel>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-admin.panel title="Security notes" description="Guardrail penting agar backend tetap aman di production.">
                <ul class="space-y-3 text-sm leading-6 text-zinc-300">
                    <li>API key hanya dipakai server-side dan tidak pernah dirender kembali ke browser.</li>
                    <li>Extension API dibatasi oleh token middleware dan throttle per menit.</li>
                    <li>Prompt dan parameter bisa diperbarui tanpa redeploy aplikasi.</li>
                </ul>
            </x-admin.panel>

            <x-admin.panel title="Fallback config" description="Default dari environment tetap tersedia bila nilai tertentu belum tersimpan di database.">
                <dl class="space-y-3 text-sm text-zinc-300">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Default model</dt>
                        <dd>{{ config('ai.defaults.model') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Default temperature</dt>
                        <dd>{{ config('ai.defaults.temperature') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Rate limit</dt>
                        <dd>{{ config('ai.rate_limit.per_minute') }}/minute</dd>
                    </div>
                </dl>
            </x-admin.panel>
        </div>
    </div>
</div>
