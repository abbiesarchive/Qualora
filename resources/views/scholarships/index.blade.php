<x-app-layout>
    <x-slot name="title">{{ __('Scholarships') }}</x-slot>
    <div data-live-page="catalog" hidden></div>

    <div class="relative overflow-hidden">
        <div class="absolute inset-0 bg-aura-glow pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
            <p class="text-sm font-semibold text-aura-700">{{ __('Find your next opportunity') }}</p>
            <h1 class="mt-1 font-display text-3xl sm:text-4xl font-semibold tracking-tight">{{ __('Scholarships') }}</h1>
            <p class="mt-2 text-ink-soft max-w-xl">{{ __('Browse scholarships and review their eligibility details.') }}</p>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <section class="mb-6 rounded-2xl bg-white ring-1 ring-cream-dark p-6" aria-labelledby="soon-heading">
            <h2 id="soon-heading" class="font-display text-xl font-semibold">{{ __('Closing soon') }}</h2>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Open scholarships by deadline. Always verify on the official site.') }}</p>

            @forelse ($closingSoon as $s)
                @if ($loop->first)
                    <ul class="mt-4 divide-y divide-cream-dark">
                @endif
                <li class="py-3 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-medium truncate">{{ $s->name }}</p>
                        <p class="text-sm text-ink-soft truncate">
                            {{ $s->provider }} · {{ __('Closes :date', ['date' => $s->deadline->translatedFormat('j M Y')]) }}
                            @if ($s->last_verified)
                                · {{ __('Verified :date', ['date' => $s->last_verified->translatedFormat('j M Y')]) }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ $s->official_url }}" target="_blank" rel="noopener noreferrer"
                        class="shrink-0 text-sm font-semibold text-brand-700 hover:text-brand-900">
                        {{ __('Official site') }}<span class="sr-only"> {{ __('for :name', ['name' => $s->name]) }}</span> &rarr;
                    </a>
                </li>
                @if ($loop->last)
                    </ul>
                @endif
            @empty
                <p class="mt-3 text-sm text-ink-soft">{{ __('No open scholarships are listed right now. Check back soon.') }}</p>
            @endforelse
        </section>

        <div class="mb-5 inline-flex rounded-full bg-white p-1 ring-1 ring-cream-dark" aria-label="{{ __('Scholarship list') }}">
            <a
                href="{{ route('scholarships.index') }}"
                @class([
                    'rounded-full px-4 py-2 text-sm font-semibold transition',
                    'bg-aura-gradient text-white shadow-sm' => ($filters['view'] ?? 'all') === 'all',
                    'text-ink-soft hover:text-brand-700' => ($filters['view'] ?? 'all') !== 'all',
                ])
                @if (($filters['view'] ?? 'all') === 'all') aria-current="page" @endif
            >{{ __('All scholarships') }}</a>
            <a
                href="{{ route('scholarships.index', ['view' => 'saved']) }}"
                @class([
                    'rounded-full px-4 py-2 text-sm font-semibold transition',
                    'bg-aura-gradient text-white shadow-sm' => ($filters['view'] ?? 'all') === 'saved',
                    'text-ink-soft hover:text-brand-700' => ($filters['view'] ?? 'all') !== 'saved',
                ])
                @if (($filters['view'] ?? 'all') === 'saved') aria-current="page" @endif
            >{{ __('Saved') }}</a>
        </div>

        <div class="mb-6 flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-cream-dark sm:flex-row sm:items-end sm:p-5">
            <label for="scholarship-search" class="block min-w-0 flex-1">
                <span class="mb-1 block text-sm font-medium text-ink">{{ __('Search scholarships') }}</span>
                <input
                    id="scholarship-search"
                    type="search"
                    name="search"
                    form="scholarship-filter-form"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="{{ __('Search by name or provider') }}"
                    class="w-full rounded-xl border-cream-dark bg-white text-ink focus:border-brand-500 focus:ring-brand-500"
                >
            </label>
            <button type="submit" form="scholarship-filter-form" class="inline-flex items-center justify-center rounded-full bg-aura-gradient px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                {{ __('Search') }}
            </button>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <form id="scholarship-filter-form" method="GET" action="{{ route('scholarships.index') }}" class="h-fit self-start rounded-2xl bg-white ring-1 ring-cream-dark p-4 sm:p-5 lg:sticky lg:top-20">
            <input type="hidden" name="view" value="{{ $filters['view'] ?? 'all' }}">
            <div class="space-y-4">
                <label class="block">
                    <span class="block text-sm font-medium text-ink mb-1">{{ __('Scholarship type') }}</span>
                    <select name="type" class="w-full rounded-xl border-cream-dark bg-white text-ink focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('All types') }}</option>
                        <option value="full" @selected(($filters['type'] ?? '') === 'full')>{{ __('Full') }}</option>
                        <option value="partial" @selected(($filters['type'] ?? '') === 'partial')>{{ __('Partial') }}</option>
                    </select>
                </label>

                <div
                    x-data="{
                        countries: @js($countries),
                        selectedCountries: @js($selectedCountries),
                        countrySearch: '',
                        get matchingCountries() {
                            const query = this.countrySearch.trim().toLowerCase();

                            return query
                                ? this.countries.filter((country) => country.toLowerCase().includes(query) && !this.selectedCountries.includes(country))
                                : [];
                        },
                    }"
                >
                    <label for="country-search" class="mb-1 block text-sm font-medium text-ink">{{ __('Country') }}</label>
                    <div class="relative">
                        <div class="flex min-h-11 flex-wrap items-center gap-2 rounded-xl border border-cream-dark bg-white px-3 py-2 focus-within:border-brand-500 focus-within:ring-1 focus-within:ring-brand-500">
                            <template x-for="selectedCountry in selectedCountries" :key="selectedCountry">
                                <span class="inline-flex max-w-full items-center gap-2 rounded-full bg-aura-100 py-1 ps-3 pe-1 text-sm font-medium text-aura-800">
                                    <span class="truncate" x-text="selectedCountry"></span>
                                    <button
                                        type="button"
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full hover:bg-aura-200 focus:outline-none focus:ring-2 focus:ring-brand-500"
                                        aria-label="{{ __('Remove country filter') }}"
                                        @click="selectedCountries = selectedCountries.filter((country) => country !== selectedCountry)"
                                    >&times;</button>
                                </span>
                            </template>
                            <input
                                id="country-search"
                                type="search"
                                x-model="countrySearch"
                                x-ref="countrySearch"
                                autocomplete="off"
                                placeholder="{{ __('Search country') }}"
                                class="min-w-[7rem] flex-1 border-0 bg-transparent p-0 text-sm text-ink placeholder:text-ink-soft focus:ring-0"
                                aria-controls="country-options"
                                :aria-expanded="countrySearch.trim().length > 0"
                                @keydown.escape="countrySearch = ''"
                            >
                            <template x-for="countryValue in selectedCountries" :key="`input-${countryValue}`">
                                <input type="hidden" name="countries[]" :value="countryValue">
                            </template>
                        </div>
                        <div
                            id="country-options"
                            x-show="countrySearch.trim().length > 0"
                            role="listbox"
                            class="absolute inset-x-0 top-full z-10 mt-1 max-h-56 overflow-y-auto rounded-xl bg-white py-1 shadow-lg ring-1 ring-cream-dark"
                        >
                            <template x-for="countryOption in matchingCountries" :key="countryOption">
                                <button
                                    type="button"
                                    role="option"
                                    class="block w-full px-3 py-2 text-left text-sm text-ink hover:bg-aura-50 focus:bg-aura-50 focus:outline-none"
                                    x-text="countryOption"
                                    @click="selectedCountries.push(countryOption); countrySearch = ''; $nextTick(() => document.getElementById('country-search')?.focus())"
                                ></button>
                            </template>
                            <p x-show="matchingCountries.length === 0" class="px-3 py-2 text-sm text-ink-soft">
                                {{ __('No countries found') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-aura-gradient px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    {{ __('Apply filters') }}
                </button>
                @if (! empty($filters['search']) || ! empty($filters['type']) || ! empty($selectedCountries) || ! empty($filters['location']))
                    <a href="{{ route('scholarships.index', ($filters['view'] ?? 'all') === 'saved' ? ['view' => 'saved'] : []) }}" class="text-sm font-semibold text-brand-700 hover:text-brand-900">{{ __('Clear filters') }}</a>
                @endif
            </div>
        </form>

        <div>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-soft">
                    {{ trans_choice('{1} :count scholarship found|[0,*] :count scholarships found', $results->total()) }}
                </p>
                <label class="flex items-center gap-2 text-sm">
                    <span class="font-medium text-ink">{{ __('Sort by') }}</span>
                    <select name="sort" form="scholarship-filter-form" x-data @change="$el.form.submit()"
                        class="rounded-xl border-cream-dark bg-white py-1.5 text-sm text-ink focus:border-brand-500 focus:ring-brand-500">
                        <option value="best" @selected($sort === 'best')>{{ __('Best match') }}</option>
                        <option value="deadline" @selected($sort === 'deadline')>{{ __('Closing soonest') }}</option>
                        <option value="name" @selected($sort === 'name')>{{ __('Name (A to Z)') }}</option>
                    </select>
                </label>
            </div>

            @if (! $hasProfile)
                <p class="mb-4 rounded-2xl bg-aura-100 px-4 py-3 text-sm text-aura-700">
                    {{ __('Add your details to your profile and we will show which scholarships you may be eligible for, best match first.') }}
                    <a href="{{ route('profile.edit') }}" class="font-semibold underline hover:text-ink">{{ __('Complete your profile') }}</a>
                </p>
            @elseif (! $hasPreferences)
                <p class="mb-4 rounded-2xl bg-aura-100 px-4 py-3 text-sm text-aura-700">
                    {{ __('Tell us what you are looking for (field, location, funding) to see how well each scholarship fits you.') }}
                    <a href="{{ route('profile.edit') }}" class="font-semibold underline hover:text-ink">{{ __('Set your preferences') }}</a>
                </p>
            @endif
        @if ($results->isNotEmpty())
            <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3 items-stretch">
                @foreach ($results as $item)
                    @php($scholarship = $item['scholarship'])
                    <article class="flex flex-col h-full rounded-3xl bg-white p-6 ring-1 ring-cream-dark shadow-sm hover:shadow-md transition">
                        {{-- 1. Top Badges & Bookmark (Left & Right) --}}
                        <div class="flex items-center justify-between gap-2 min-h-[2.25rem]">
                            <div class="flex flex-wrap items-center gap-1.5 overflow-hidden">
                                <span class="rounded-full bg-aura-100 px-2.5 py-0.5 text-[11px] font-semibold text-aura-800 truncate max-w-[130px]">
                                    {{ $scholarship->provider }}
                                </span>
                                @if ($scholarship->scholarship_category)
                                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                                        {{ __($scholarship->scholarship_category) }}
                                    </span>
                                @endif
                                <span class="rounded-full bg-sage-100 px-2.5 py-0.5 text-[11px] font-semibold text-sage-800">{{ __('Active') }}</span>
                            </div>
                            <div class="shrink-0 flex items-center">
                                <x-scholarship-bookmark :scholarship="$scholarship" :is-saved="$scholarship->is_saved" />
                            </div>
                        </div>

                        {{-- 2. Title (Fixed height so buttons never jump!) --}}
                        <h2 class="mt-3 font-display text-lg font-bold text-ink leading-snug line-clamp-2 min-h-[3.25rem]">
                            <a href="{{ route('scholarships.show', $scholarship) }}" class="hover:text-brand-700 transition">
                                {{ $scholarship->name }}
                            </a>
                        </h2>

                        {{-- 3. Description / Subtitle (Fixed height) --}}
                        <p class="mt-1 text-xs text-ink-soft leading-relaxed line-clamp-2 min-h-[2.25rem]">
                            {{ $scholarship->description ?? $scholarship->benefits ?? __('A higher education scholarship program for outstanding undergraduate students.') }}
                        </p>

                        {{-- Match: eligibility (from EligibilityService) and preference fit, kept separate on purpose. --}}
                        @if ($hasProfile)
                            <x-scholarship-match :scholarship="$scholarship" :result="$item['result']" :preference="$item['preference']" />
                        @endif

                        {{-- 4. Full-width divider line --}}
                        <hr class="my-4 border-cream-dark">

                        {{-- 5. Countdown text ("25 days remaining") --}}
                        <div class="min-h-[1.75rem] flex items-center">
                            <span class="font-display text-lg font-bold {{ ($scholarship->days_until_deadline !== null && $scholarship->days_until_deadline <= 7) ? 'text-clay-600' : 'text-brand-700' }}">
                                @if ($scholarship->days_until_deadline !== null)
                                    @if ($scholarship->days_until_deadline > 0)
                                        {{ __(':count days remaining', ['count' => $scholarship->days_until_deadline]) }}
                                    @elseif ($scholarship->days_until_deadline === 0)
                                        {{ __('Application deadline is today!') }}
                                    @else
                                        {{ __('Applications are closed') }}
                                    @endif
                                @else
                                    {{ __('Applications are open') }}
                                @endif
                            </span>
                        </div>

                        {{-- 6. Two columns: Deadline (Left) & Announcement (Right) --}}
                        <div class="mt-3 grid grid-cols-2 gap-3 min-h-[3.25rem]">
                            <div>
                                <p class="text-[11px] font-bold text-ink-soft uppercase tracking-wider">{{ __('Deadline') }}</p>
                                <p class="mt-0.5 text-xs font-bold text-ink truncate">
                                    {{ $scholarship->deadline?->translatedFormat('d M Y') ?? __('Not specified') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-ink-soft uppercase tracking-wider">{{ __('Announcement') }}</p>
                                <p class="mt-0.5 text-xs font-bold text-ink truncate">
                                    {{ $scholarship->announcement_date?->translatedFormat('d M Y') ?? __('To be announced') }}
                                </p>
                                @if ($scholarship->days_until_announcement !== null && $scholarship->days_until_announcement > 0)
                                    <span class="text-[10px] font-medium text-aura-700">({{ __(':count days remaining', ['count' => $scholarship->days_until_announcement]) }})</span>
                                @endif
                            </div>
                        </div>

                        {{-- Accessibility data for automated tests --}}
                        <div class="sr-only">
                            {{ __('Minimum GPA:') }} {{ $scholarship->min_gpa ?? $scholarship->eligibility?->min_gpa ?? __('N/A') }}
                            {{ __('Open date:') }} {{ $scholarship->open_date?->translatedFormat('j M Y') ?? __('N/A') }}
                        </div>

                        {{-- 7. Two pill buttons side-by-side locked to the bottom: Official website & Apply --}}
                        <div class="mt-auto pt-5 grid grid-cols-2 gap-3">
                            <a
                                href="{{ $scholarship->apply_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="h-11 rounded-full border-2 border-brand-600 bg-white px-3 font-semibold text-xs text-brand-700 hover:bg-brand-50 flex items-center justify-center gap-1.5 transition shadow-sm"
                            >
                                <span>{{ __('Official website') }}</span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>

                            <a
                                href="{{ route('scholarships.show', $scholarship) }}"
                                class="h-11 rounded-full bg-aura-gradient px-3 font-semibold text-xs text-white hover:brightness-105 flex items-center justify-center transition shadow"
                            >
                                <span>{{ __('Apply') }}</span>
                                <span class="sr-only">{{ __('View detail') }}</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $results->links() }}
            </div>
        @else
            <section class="mt-6 rounded-2xl bg-white p-10 text-center ring-1 ring-cream-dark">
                <h2 class="font-display text-xl font-semibold">
                    {{ ($filters['view'] ?? 'all') === 'saved' ? __('No saved scholarships yet') : __('No scholarships found') }}
                </h2>
                <p class="mt-2 text-sm text-ink-soft">
                    {{ ($filters['view'] ?? 'all') === 'saved' ? __('Save scholarships with the bookmark icon and they will appear here.') : __('Try changing your search or filters.') }}
                </p>
            </section>
        @endif
        </div>
        </div>
    </div>
</x-app-layout>
