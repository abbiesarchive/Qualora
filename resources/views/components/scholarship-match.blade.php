@props(['scholarship', 'result', 'preference'])

@php
    // Rules about the scholarship itself (open, deadline) are already shown elsewhere on the card.
    $studentChecks = collect($result['checks'])->reject(fn ($c) => in_array($c['rule'], ['is_active', 'deadline'], true));
    // Strict: a loose where() would treat unknown (null) as failed.
    $failed = $studentChecks->whereStrict('passed', false);
    $unknown = $studentChecks->whereNull('passed');
    // Gaps first (what to work on), then what the student still has to add.
    $todo = $failed->merge($unknown)->values();
    // Written rules the code cannot check, so the student must read them.
    $hasOtherRules = filled($scholarship->other_requirements) || filled($scholarship->eligibility?->additional_notes);
    $documentCount = $scholarship->documentsList->isNotEmpty()
        ? $scholarship->documentsList->where('is_required', true)->count()
        : count($scholarship->required_documents ?? []);
    $nothingKnown = $failed->isEmpty() && $result['met'] === 0 && $result['total'] > 0;
    $toCheck = $todo->count() + ($hasOtherRules ? 1 : 0);
    $percent = $preference['percent'];

    [$statusText, $statusClass, $dotClass] = match (true) {
        $nothingKnown => [__('Add your details to check'), 'bg-cream-dark text-ink-soft', 'bg-ink-soft'],
        $result['status'] === 'eligible' => [__('You may be eligible'), 'bg-sage-100 text-sage-800', 'bg-sage-600'],
        $result['status'] === 'almost' => [__('Almost there'), 'bg-glow-100 text-glow-700', 'bg-glow-500'],
        default => [__('Not a match yet'), 'bg-clay-100 text-clay-800', 'bg-clay-600'],
    };

@endphp

<div class="mt-3" x-data="{ open: false }" data-match-status="{{ $result['status'] }}">
    {{-- Eligibility at a glance + toggle. The preference % is shown in the ring beside this. --}}
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
            {{ $statusText }}
        </span>
        <span class="text-xs text-ink-soft">
            @if ($result['total'] > 0)
                {{ __(':met of :total requirements met', ['met' => $result['met'], 'total' => $result['total']]) }}
            @endif
            @if ($result['total'] > 0 && $toCheck > 0) · @endif
            @if ($toCheck > 0)
                {{ trans_choice('{1} :count thing to check|[2,*] :count things to check', $toCheck) }}
            @endif
        </span>
        <button type="button" @click="open = !open" :aria-expanded="open"
            class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-700 hover:text-brand-900">
            <span x-text="open ? @js(__('Hide details')) : @js(__('Details'))">{{ __('Details') }}</span>
            <svg class="h-3 w-3 transition" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
    </div>

    {{-- Details, collapsed by default to keep the card short --}}
    <div x-show="open" x-cloak x-transition.opacity class="mt-3 grid gap-4 rounded-2xl bg-cream p-4 text-xs sm:grid-cols-2">
        @if ($preference['items'])
            <div>
                <p class="font-semibold text-ink">
                    {{ __('Your preferences') }}
                    @if ($percent !== null)
                        <span class="font-normal text-ink-soft">· {{ __(':fits of :total fit', ['fits' => $preference['fits'], 'total' => $preference['total']]) }}</span>
                    @endif
                </p>
                <ul class="mt-1 space-y-1 text-ink-soft">
                    @foreach ($preference['items'] as $pref)
                        <li class="flex gap-2">
                            <span aria-hidden="true" @class([
                                'shrink-0 font-bold',
                                'text-sage-600' => $pref['fits'] === true,
                                'text-clay-600' => $pref['fits'] === false,
                            ])>{{ $pref['fits'] === true ? '✓' : ($pref['fits'] === false ? '✕' : '?') }}</span>
                            <span>{{ $pref['detail'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($todo->isNotEmpty() || $hasOtherRules || $documentCount > 0)
            <div>
                <p class="font-semibold text-ink">{{ __('What you may need') }}</p>
                <ul class="mt-1 space-y-1 text-ink-soft">
                    @foreach ($todo as $check)
                        <li class="flex gap-2">
                            <span aria-hidden="true" @class(['shrink-0 font-bold', 'text-clay-600' => $check['passed'] === false])>{{ $check['passed'] === false ? '!' : '+' }}</span>
                            <span>{{ $check['detail'] }}</span>
                        </li>
                    @endforeach
                    @if ($hasOtherRules)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="shrink-0 font-bold">i</span>
                            <span>{{ __('Other written requirements we cannot check for you. Read them on the details page.') }}</span>
                        </li>
                    @endif
                    @if ($documentCount > 0)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="shrink-0 font-bold">#</span>
                            <span>{{ trans_choice('{1} :count document to prepare|[2,*] :count documents to prepare', $documentCount) }}</span>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <a href="{{ route('scholarships.show', $scholarship) }}" class="font-semibold text-brand-700 hover:text-brand-900 sm:col-span-2">
            {{ __('See the full requirements') }} &rarr;
        </a>
    </div>
</div>
