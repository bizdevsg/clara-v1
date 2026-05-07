@props([
    'title',
    'value',
    'description' => null,
    'accent' => 'from-sky-500/20 via-cyan-400/10 to-transparent',
])

<div {{ $attributes->class('relative overflow-hidden rounded-3xl border border-white/10 bg-zinc-950 p-6 shadow-[0_24px_80px_-32px_rgba(0,0,0,0.85)]') }}>
    <div class="absolute inset-0 bg-gradient-to-br {{ $accent }}"></div>
    <div class="relative">
        <p class="text-sm font-medium uppercase tracking-[0.2em] text-zinc-500">{{ $title }}</p>
        <p class="mt-5 text-3xl font-semibold text-white">{{ $value }}</p>

        @if ($description)
            <p class="mt-3 text-sm text-zinc-400">{{ $description }}</p>
        @endif
    </div>
</div>
