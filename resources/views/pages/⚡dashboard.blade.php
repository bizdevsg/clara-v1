<?php

use App\Models\AiLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    #[Computed]
    public function statCards(): array
    {
        $totalRequests = AiLog::query()->count();
        $totalReplies = AiLog::query()->whereNotNull('ai_reply')->count();
        $requestsToday = AiLog::query()->whereDate('created_at', now()->toDateString())->count();
        $successRate = $totalRequests > 0 ? round(($totalReplies / $totalRequests) * 100) : 0;

        return [
            [
                'title' => 'Total requests',
                'value' => number_format($totalRequests),
                'description' => 'Semua permintaan AI reply yang tercatat.',
                'accent' => 'from-sky-500/25 via-cyan-400/15 to-transparent',
            ],
            [
                'title' => 'Total users',
                'value' => number_format(User::query()->count()),
                'description' => 'Akun admin yang bisa mengakses dashboard.',
                'accent' => 'from-emerald-500/25 via-teal-400/15 to-transparent',
            ],
            [
                'title' => 'Total AI replies',
                'value' => number_format($totalReplies),
                'description' => 'Reply yang berhasil dihasilkan provider AI.',
                'accent' => 'from-fuchsia-500/25 via-pink-400/15 to-transparent',
            ],
            [
                'title' => 'Requests today',
                'value' => number_format($requestsToday),
                'description' => "Success rate {$successRate}% untuk request hari ini dan sebelumnya.",
                'accent' => 'from-amber-500/25 via-orange-400/15 to-transparent',
            ],
        ];
    }

    #[Computed]
    public function chartData(): array
    {
        $from = now()->subDays(6)->startOfDay();

        $counts = AiLog::query()
            ->selectRaw('DATE(created_at) as log_date, COUNT(*) as total')
            ->where('created_at', '>=', $from)
            ->groupBy('log_date')
            ->pluck('total', 'log_date');

        $days = collect(range(0, 6))
            ->map(function (int $offset) use ($counts): array {
                $date = now()->subDays(6 - $offset);
                $key = $date->toDateString();

                return [
                    'label' => $date->format('D'),
                    'date' => $key,
                    'total' => (int) ($counts[$key] ?? 0),
                ];
            });

        $peak = max($days->max('total'), 1);

        return $days
            ->map(fn (array $day): array => [
                ...$day,
                'height' => max((int) round(($day['total'] / $peak) * 100), $day['total'] > 0 ? 14 : 6),
            ])
            ->all();
    }

    #[Computed]
    public function modelBreakdown(): array
    {
        return AiLog::query()
            ->selectRaw('COALESCE(model, ?) as label, COUNT(*) as total', ['unknown'])
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) $row->label,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    #[Computed]
    public function recentLogs(): array
    {
        return AiLog::query()
            ->latest('created_at')
            ->limit(6)
            ->get(['incoming_message', 'ai_reply', 'model', 'tokens', 'created_at'])
            ->map(fn (AiLog $log): array => [
                'incoming_message' => $log->incoming_message,
                'ai_reply' => $log->ai_reply,
                'model' => $log->model ?? 'unknown',
                'tokens' => $log->tokens ?? 0,
                'created_at' => $log->created_at?->format('d M Y H:i'),
            ])
            ->all();
    }
}; ?>

<div class="min-h-full bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.16),_transparent_28%),radial-gradient(circle_at_80%_20%,_rgba(244,114,182,0.14),_transparent_24%),linear-gradient(180deg,_rgba(9,9,11,0)_0%,_rgba(9,9,11,0.9)_100%)] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
        <div class="rounded-[2rem] border border-white/10 bg-zinc-950/80 p-6 shadow-[0_32px_120px_-40px_rgba(0,0,0,0.95)] backdrop-blur sm:p-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl space-y-3">
                    <span class="inline-flex w-fit items-center rounded-full border border-sky-400/20 bg-sky-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.3em] text-sky-300">
                        WhatsApp AI Reply Control Center
                    </span>
                    <h1 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">Monitor request extension, kualitas balasan AI, dan konfigurasi backend dari satu dashboard.</h1>
                    <p class="max-w-2xl text-sm leading-6 text-zinc-400 sm:text-base">
                        Sistem ini hanya menghasilkan rekomendasi jawaban. Tidak ada automation WhatsApp, auto send, atau blast message.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <a
                        href="{{ route('ai-settings.index') }}"
                        wire:navigate
                        class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm font-medium text-white transition hover:border-sky-400/40 hover:bg-sky-400/10"
                    >
                        Manage AI settings
                    </a>
                    <a
                        href="{{ route('ai-logs.index') }}"
                        wire:navigate
                        class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm font-medium text-white transition hover:border-emerald-400/40 hover:bg-emerald-400/10"
                    >
                        Review AI logs
                    </a>
                </div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->statCards as $card)
                <x-admin.stat-card
                    :title="$card['title']"
                    :value="$card['value']"
                    :description="$card['description']"
                    :accent="$card['accent']"
                />
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
            <x-admin.panel title="Weekly requests" description="Tren request tujuh hari terakhir untuk melihat ritme penggunaan extension.">
                <div class="flex items-end gap-3">
                    @foreach ($this->chartData as $day)
                        <div class="flex flex-1 flex-col items-center gap-3">
                            <div class="flex h-52 w-full items-end rounded-2xl border border-white/5 bg-white/[0.03] p-2">
                                <div
                                    class="w-full rounded-xl bg-gradient-to-t from-sky-500 via-cyan-400 to-teal-300 shadow-[0_20px_40px_-18px_rgba(34,211,238,0.8)]"
                                    style="height: {{ $day['height'] }}%;"
                                    title="{{ $day['date'] }}: {{ $day['total'] }} requests"
                                ></div>
                            </div>
                            <div class="text-center">
                                <p class="text-sm font-medium text-white">{{ $day['label'] }}</p>
                                <p class="text-xs text-zinc-500">{{ $day['total'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-admin.panel>

            <x-admin.panel title="Model usage" description="Model yang paling sering dipakai pada reply generation terbaru.">
                <div class="space-y-4">
                    @forelse ($this->modelBreakdown as $row)
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="truncate font-medium text-white">{{ $row['label'] }}</span>
                                <span class="text-zinc-400">{{ number_format($row['total']) }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-white/5">
                                <div
                                    class="h-2 rounded-full bg-gradient-to-r from-fuchsia-500 via-pink-400 to-rose-300"
                                    style="width: {{ max(min($row['total'] * 14, 100), 12) }}%;"
                                ></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-400">Belum ada data model usage. Jalankan request pertama dari extension untuk mulai melihat statistik.</p>
                    @endforelse
                </div>
            </x-admin.panel>
        </div>

        <x-admin.panel title="Recent AI activity" description="Snapshot request terakhir yang masuk ke backend.">
            <div class="overflow-hidden rounded-2xl border border-white/5">
                <div class="hidden grid-cols-[1.2fr_1.2fr_0.7fr_0.4fr_0.7fr] gap-4 bg-white/[0.03] px-5 py-3 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:grid">
                    <span>Incoming message</span>
                    <span>AI reply</span>
                    <span>Model</span>
                    <span>Tokens</span>
                    <span>Created</span>
                </div>

                <div class="divide-y divide-white/5">
                    @forelse ($this->recentLogs as $log)
                        <div class="grid gap-3 px-5 py-4 text-sm lg:grid-cols-[1.2fr_1.2fr_0.7fr_0.4fr_0.7fr] lg:items-start lg:gap-4">
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:hidden">Incoming message</p>
                                <p class="line-clamp-3 text-zinc-200">{{ $log['incoming_message'] }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:hidden">AI reply</p>
                                <p class="line-clamp-3 text-zinc-300">{{ $log['ai_reply'] ?: 'Failed or empty response' }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:hidden">Model</p>
                                <span class="inline-flex rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-zinc-200">{{ $log['model'] }}</span>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:hidden">Tokens</p>
                                <p class="font-medium text-white">{{ number_format($log['tokens']) }}</p>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 lg:hidden">Created</p>
                                <p class="text-zinc-400">{{ $log['created_at'] }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-sm text-zinc-400">
                            Belum ada log AI. Endpoint akan mengisi tabel ini setelah extension mulai meminta saran balasan.
                        </div>
                    @endforelse
                </div>
            </div>
        </x-admin.panel>
    </div>
</div>
