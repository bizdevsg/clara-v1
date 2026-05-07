<?php

use App\Models\ExtensionToken;
use App\Services\ExtensionTokenService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Extension Tokens')] class extends Component {
    use WithPagination;

    public string $name = '';
    public ?string $plainTextToken = null;

    public function createToken(ExtensionTokenService $tokenService): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $created = $tokenService->create($validated['name']);

        $this->plainTextToken = $created['plain_text_token'];
        $this->reset('name');
        $this->resetPage();

        Flux::toast(variant: 'success', text: __('Extension token created.'));
    }

    public function toggleToken(int $tokenId): void
    {
        $token = ExtensionToken::query()->findOrFail($tokenId);
        $token->update([
            'is_active' => ! $token->is_active,
        ]);

        Flux::toast(
            variant: 'success',
            text: $token->is_active ? __('Token activated.') : __('Token deactivated.'),
        );
    }

    #[Computed]
    public function tokens()
    {
        return ExtensionToken::query()
            ->latest()
            ->paginate(10);
    }
}; ?>

<div class="min-h-full bg-[radial-gradient(circle_at_top,_rgba(16,185,129,0.14),_transparent_22%),radial-gradient(circle_at_90%_10%,_rgba(56,189,248,0.12),_transparent_20%),linear-gradient(180deg,_rgba(9,9,11,0)_0%,_rgba(9,9,11,0.92)_100%)] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <x-admin.panel title="Create extension token" description="Gunakan token ini pada browser extension untuk mengakses endpoint generate reply secara aman.">
            <form wire:submit="createToken" class="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-end">
                <flux:field>
                    <flux:label>Token name</flux:label>
                    <flux:input wire:model="name" type="text" placeholder="Production browser extension" />
                    <flux:description>Beri nama yang mudah dikenali untuk environment atau pengguna extension.</flux:description>
                    <flux:error name="name" />
                </flux:field>

                <flux:button type="submit" variant="primary" class="h-fit">Generate token</flux:button>
            </form>

            @if ($plainTextToken)
                <div class="mt-6 rounded-2xl border border-emerald-400/20 bg-emerald-400/10 p-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-300">Visible once</p>
                    <p class="mt-2 break-all font-mono text-sm text-white">{{ $plainTextToken }}</p>
                    <p class="mt-2 text-sm text-emerald-100/80">Token yang tersimpan di database sudah di-hash dan tidak bisa dibaca ulang dari dashboard.</p>
                </div>
            @endif
        </x-admin.panel>

        <x-admin.panel title="Issued tokens" description="Aktifkan atau nonaktifkan akses extension tanpa mengubah token lain.">
            <div class="overflow-hidden rounded-2xl border border-white/5">
                <div class="hidden grid-cols-[1.2fr_0.7fr_0.7fr_0.6fr] gap-4 bg-white/[0.03] px-5 py-3 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 md:grid">
                    <span>Name</span>
                    <span>Status</span>
                    <span>Created</span>
                    <span>Action</span>
                </div>

                <div class="divide-y divide-white/5">
                    @forelse ($this->tokens as $token)
                        <div class="grid gap-3 px-5 py-4 text-sm md:grid-cols-[1.2fr_0.7fr_0.7fr_0.6fr] md:items-center md:gap-4">
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 md:hidden">Name</p>
                                <p class="font-medium text-white">{{ $token->name }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 md:hidden">Status</p>
                                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-medium {{ $token->is_active ? 'border-emerald-400/20 bg-emerald-400/10 text-emerald-300' : 'border-rose-400/20 bg-rose-400/10 text-rose-300' }}">
                                    {{ $token->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 md:hidden">Created</p>
                                <p class="text-zinc-400">{{ $token->created_at?->format('d M Y H:i') }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 md:hidden">Action</p>
                                <flux:button type="button" variant="ghost" wire:click="toggleToken({{ $token->id }})">
                                    {{ $token->is_active ? 'Deactivate' : 'Activate' }}
                                </flux:button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-sm text-zinc-400">
                            Belum ada token extension. Buat token pertama untuk mulai menghubungkan browser extension.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-5">
                {{ $this->tokens->links() }}
            </div>
        </x-admin.panel>
    </div>
</div>
