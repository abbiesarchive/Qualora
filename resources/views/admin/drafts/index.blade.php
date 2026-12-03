<x-app-layout>
    <x-slot name="title">Discovered drafts</x-slot>

    <div class="relative overflow-hidden">
        <div class="absolute inset-0 bg-aura-glow pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
            <a href="{{ route('admin.scholarships.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-900">&larr; Back to scholarships</a>
            <p class="mt-4 text-sm font-semibold text-aura-700">Administration</p>
            <h1 class="mt-1 font-display text-3xl sm:text-4xl font-semibold tracking-tight">Discovered drafts</h1>
            <p class="mt-2 max-w-3xl text-ink-soft">
                Scholarships the discovery tool found on official sites, grouped by the page they came from.
                The AI only copied what each page says. Review each page beside its source text, add the date you verified it, then save.
                Nothing here is visible to students.
            </p>
        </div>
    </div>

    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        @if (session('status'))
            <div role="status" class="mb-5 rounded-xl bg-sage-100 px-4 py-3 text-sm font-medium text-sage-800">{{ session('status') }}</div>
        @endif

        @forelse ($groups as $sourceUrl => $drafts)
            @php($first = $drafts->first())
            <section class="mb-4 rounded-2xl bg-white p-5 ring-1 ring-cream-dark">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">{{ parse_url($sourceUrl, PHP_URL_HOST) }} · found {{ $first->created_at->format('j M Y') }}</p>
                        <a href="{{ $sourceUrl }}" target="_blank" rel="noopener noreferrer" class="mt-1 block break-all text-sm font-semibold text-brand-700 hover:text-brand-900">{{ $sourceUrl }}</a>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($drafts as $draft)
                                <li class="rounded-full bg-aura-100 px-3 py-1 text-xs font-medium text-aura-700">{{ $draft->data['name'] ?? 'Untitled' }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <form method="POST" action="{{ route('admin.drafts.review', $first) }}">
                            @csrf
                            <button type="submit" class="inline-flex rounded-full bg-aura-gradient px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-105">
                                Review {{ $drafts->count() }} draft(s)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.drafts.discard', $first) }}" onsubmit="return confirm('Discard every draft from this page?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-clay-700 hover:text-clay-900">Discard</button>
                        </form>
                    </div>
                </div>
            </section>
        @empty
            <div class="rounded-2xl bg-white p-8 text-center ring-1 ring-cream-dark">
                <p class="font-semibold">No drafts waiting.</p>
                <p class="mt-2 text-sm text-ink-soft">Run the discovery tool from a team laptop, for example:</p>
                <pre class="mx-auto mt-3 max-w-2xl overflow-x-auto rounded-xl bg-cream px-4 py-3 text-left text-xs">php artisan scholarships:discover https://www.daad-indonesia.org/en/</pre>
                <p class="mt-3 text-sm text-ink-soft">Sites that block bots still need the <a href="{{ route('admin.scholarships.import') }}" class="font-semibold text-brand-700 hover:text-brand-900">paste flow</a>.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
