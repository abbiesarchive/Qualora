@props(['user', 'eyebrow', 'title', 'subtitle' => null])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

{{-- Branded page header for the profile and account pages, matching the other pages' glow header. --}}
<div class="relative overflow-hidden">
    <div class="absolute inset-0 bg-aura-glow pointer-events-none" aria-hidden="true"></div>
    <div class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-8">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4 sm:gap-5">
                <div class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-aura-gradient font-display text-xl font-bold text-white shadow-md ring-4 ring-white sm:h-20 sm:w-20 sm:text-2xl" aria-hidden="true">
                    {{ $initials ?: '?' }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-aura-700">{{ $eyebrow }}</p>
                    <h1 class="mt-0.5 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-1 max-w-xl text-sm text-ink-soft">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @if (trim($slot) !== '')
                <div class="shrink-0">{{ $slot }}</div>
            @endif
        </div>
    </div>
</div>
