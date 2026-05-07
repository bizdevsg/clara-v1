@props([
    'title' => null,
    'description' => null,
])

<section {{ $attributes->class('rounded-3xl border border-white/10 bg-zinc-950/70 p-6 shadow-[0_24px_80px_-32px_rgba(0,0,0,0.85)] backdrop-blur') }}>
    @if ($title || $description)
        <div class="mb-5 flex flex-col gap-1">
            @if ($title)
                <h2 class="text-lg font-semibold text-white">{{ $title }}</h2>
            @endif

            @if ($description)
                <p class="text-sm text-zinc-400">{{ $description }}</p>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>
