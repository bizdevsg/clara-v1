<?php

use App\Models\AiLog;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('AI Logs')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function summary(): array
    {
        return [
            'total' => AiLog::query()->count(),
            'success' => AiLog::query()->whereNotNull('ai_reply')->count(),
            'failed' => AiLog::query()->whereNull('ai_reply')->count(),
            'tokens' => (int) AiLog::query()->sum('tokens'),
        ];
    }

    #[Computed]
    public function logs()
    {
        return AiLog::query()
            ->when($this->search !== '', function ($query) {
                $query->where(function ($innerQuery) {
                    $innerQuery
                        ->where('incoming_message', 'like', '%'.$this->search.'%')
                        ->orWhere('ai_reply', 'like', '%'.$this->search.'%')
                        ->orWhere('model', 'like', '%'.$this->search.'%')
                        ->orWhere('ip_address', 'like', '%'.$this->search.'%');
                });
            })
            ->latest('created_at')
            ->paginate(12);
    }
}; ?>

<div class="min-h-full bg-[radial-gradient(circle_at_top,_rgba(244,114,182,0.12),_transparent_24%),radial-gradient(circle_at_80%_10%,_rgba(59,130,246,0.12),_transparent_20%),linear-gradient(180deg,_rgba(9,9,11,0)_0%,_rgba(9,9,11,0.92)_100%)] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat-card title="Total logs" :value="number_format($this->summary['total'])" description="Semua request yang berhasil maupun gagal." accent="from-sky-500/25 via-cyan-400/15 to-transparent" />
            <x-admin.stat-card title="Successful" :value="number_format($this->summary['success'])" description="Request dengan AI reply yang berhasil dibentuk." accent="from-emerald-500/25 via-lime-400/15 to-transparent" />
            <x-admin.stat-card title="Failed" :value="number_format($this->summary['failed'])" description="Request yang gagal atau menghasilkan balasan kosong." accent="from-rose-500/25 via-orange-400/15 to-transparent" />
            <x-admin.stat-card title="Tokens used" :value="number_format($this->summary['tokens'])" description="Akumulasi token dari seluruh log yang tersimpan." accent="from-fuchsia-500/25 via-pink-400/15 to-transparent" />
        </div>

        <x-admin.panel title="AI request logs" description="Cari berdasarkan pesan, model, reply, atau IP address.">
            <div class="mb-6">
                <flux:field>
                    <flux:label>Search logs</flux:label>
                    <flux:input wire:model.live.debounce.400ms="search" type="text" placeholder="Cari pesan, reply, model, atau IP..." />
                </flux:field>
            </div>

            <div class="overflow-hidden rounded-2xl border border-white/5">
                <div class="hidden grid-cols-[1.05fr_1.05fr_0.6fr_0.35fr_0.45fr_0.65fr] gap-4 bg-white/[0.03] px-5 py-3 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:grid">
                    <span>Incoming</span>
                    <span>Reply</span>
                    <span>Model</span>
                    <span>Tokens</span>
                    <span>IP</span>
                    <span>Created</span>
                </div>

                <div class="divide-y divide-white/5">
                    @forelse ($this->logs as $log)
                        <div class="grid gap-3 px-5 py-4 text-sm xl:grid-cols-[1.05fr_1.05fr_0.6fr_0.35fr_0.45fr_0.65fr] xl:gap-4">
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">Incoming</p>
                                <p class="line-clamp-4 text-zinc-200">{{ $log->incoming_message }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">Reply</p>
                                <p class="line-clamp-4 text-zinc-300">{{ $log->ai_reply ?: 'Failed or empty response' }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">Model</p>
                                <span class="inline-flex rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-zinc-200">{{ $log->model ?: 'unknown' }}</span>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">Tokens</p>
                                <p class="font-medium text-white">{{ number_format($log->tokens ?? 0) }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">IP</p>
                                <p class="font-mono text-xs text-zinc-400">{{ $log->ip_address ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 xl:hidden">Created</p>
                                <p class="text-zinc-400">{{ $log->created_at?->format('d M Y H:i') }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-sm text-zinc-400">
                            Tidak ada log yang cocok dengan filter saat ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-5">
                {{ $this->logs->links() }}
            </div>
        </x-admin.panel>
    </div>
</div>
