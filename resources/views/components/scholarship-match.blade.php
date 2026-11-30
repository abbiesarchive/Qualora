@props(['scholarship', 'result', 'preference'])

@php
    // Rules about the scholarship itself (open, deadline) are already shown elsewhere on the card.
    $studentChecks = collect($result['checks'])->reject(fn ($c) => in_array($c['rule'], ['is_active', 'deadline'], true));
    // Strict: a loose where() would treat unknown (null) as failed.
    $failed = $studentChecks->whereStrict('passed', false);
    $unknown = $studentChecks->whereNull('passed');
    // Gaps first (what to work on), then what the student still has to add.
    $todo = $failed->merge($unknown)->values();
    $shown = $todo->take(2);
    // Written rules the code cannot check, so the student must read them.
    $hasOtherRules = filled($scholarship->other_requirements) || filled($scholarship->eligibility?->additional_notes);
    $documentCount = $scholarship->documentsList->isNotEmpty()
        ? $scholarship->documentsList->where('is_required', true)->count()
        : count($scholarship->required_documents ?? []);
    $nothingKnown = $failed->isEmpty() && $result['met'] === 0 && $result['total'] > 0;

    [$statusText, $statusClass] = match (true) {
        $nothingKnown => [__('Add your details to check'), 'bg-cream-dark text-ink-soft'],
        $result['status'] === 'eligible' => [__('You may be eligible'), 'bg-sage-100 text-sage-800'],
        $result['status'] === 'almost' => [__('Almost there'), 'bg-glow-100 text-glow-700'],
        default => [__('Not a match yet'), 'bg-clay-100 text-clay-800'],
    };
@endphp

<div class="mt-4 space-y-3 rounded-2xl bg-cream px-4 py-3" data-match-status="{{ $result['status'] }}">
    <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusClass }}">{{ $statusText }}</span>
        @if ($result['total'] > 0)
            <span class="text-[11px] font-medium text-ink-soft">
                {{ __(':met of :total requirements met', ['met' => $result['met'], 'total' => $result['total']]) }}
            </span>
        @endif
    </div>

    @if ($preference['percent'] !== null)
        <div>
            <div class="flex items-center justify-between text-[11px] font-semibold text-ink">
                <span>{{ __('Fits your preferences') }}</span>
                <span>{{ $preference['percent'] }}%</span>
            </div>
            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-cream-dark"
                role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $preference['percent'] }}"
                aria-label="{{ __('Fits your preferences') }}">
                <div class="h-full rounded-full bg-aura-500" style="width: {{ $preference['percent'] }}%"></div>
            </div>
            <ul class="mt-1.5 space-y-0.5 text-[11px] text-ink-soft">
                @foreach ($preference['items'] as $pref)
                    <li class="flex gap-1.5">
                        <span aria-hidden="true">{{ $pref['fits'] === true ? '✓' : ($pref['fits'] === false ? '·' : '?') }}</span>
                        <span>{{ $pref['detail'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($shown->isNotEmpty() || $hasOtherRules || $documentCount > 0)
        <div>
            <p class="text-[11px] font-semibold text-ink">{{ __('What you may need') }}</p>
            <ul class="mt-1 space-y-0.5 text-[11px] text-ink-soft">
                @foreach ($shown as $check)
                    <li class="flex gap-1.5">
                        <span aria-hidden="true">{{ $check['passed'] === false ? '!' : '+' }}</span>
                        <span>{{ $check['detail'] }}</span>
                    </li>
                @endforeach
                @if ($hasOtherRules)
                    <li class="flex gap-1.5">
                        <span aria-hidden="true">i</span>
                        <span>{{ __('Other written requirements we cannot check for you. Read them on the details page.') }}</span>
                    </li>
                @endif
                @if ($documentCount > 0)
                    <li class="flex gap-1.5">
                        <span aria-hidden="true">#</span>
                        <span>{{ trans_choice('{1} :count document to prepare|[2,*] :count documents to prepare', $documentCount) }}</span>
                    </li>
                @endif
            </ul>
            @if ($todo->count() > $shown->count())
                <a href="{{ route('scholarships.show', $scholarship) }}" class="mt-1 inline-block text-[11px] font-semibold text-brand-700 hover:text-brand-900">
                    {{ trans_choice('{1} and :count more on the details page|[2,*] and :count more on the details page', $todo->count() - $shown->count()) }}
                </a>
            @endif
        </div>
    @endif
</div>
