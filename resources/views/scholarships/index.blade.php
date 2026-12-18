<x-app-layout>
    <x-slot name="title">{{ __('Scholarships') }}</x-slot>
    <div data-live-page="catalog" hidden></div>

    <div class="relative overflow-hidden">
        <div class="absolute inset-0 bg-aura-glow pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
            <p class="text-sm font-semibold text-aura-700">{{ __('Find your next opportunity') }}</p>
            <h1 class="mt-1 font-display text-3xl sm:text-4xl font-semibold tracking-tight">{{ __('Scholarships') }}</h1>
            <p class="mt-2 text-ink-soft max-w-xl">{{ __('Browse scholarships and review their eligibility details.') }}</p>
        </div>
    </div>

    {{-- Wide screens: main column + "Closing soon" rail on the right. Smaller screens: "Closing soon" stays on top. --}}
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 xl:grid xl:grid-cols-[minmax(0,1fr)_19rem] xl:items-start xl:gap-6">
        <section class="mb-6 rounded-2xl bg-white ring-1 ring-cream-dark p-6 xl:sticky xl:top-20 xl:col-start-2 xl:row-start-1 xl:mb-0 xl:p-5" aria-labelledby="soon-heading">
            <h2 id="soon-heading" class="font-display text-xl font-semibold">{{ __('Closing soon') }}</h2>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Open scholarships by deadline. Always verify on the official site.') }}</p>

            @forelse ($closingSoon as $s)
                @if ($loop->first)
                    <ul class="mt-4 divide-y divide-cream-dark">
                @endif
                <li class="py-3 flex items-center justify-between gap-4 xl:flex-col xl:items-start xl:gap-1">
                    <div class="min-w-0">
                        <p class="font-medium truncate xl:whitespace-normal xl:line-clamp-2">{{ $s->name }}</p>
                        <p class="text-sm text-ink-soft truncate xl:whitespace-normal xl:text-xs">
                            {{ $s->provider }} · {{ __('Closes :date', ['date' => $s->deadline->translatedFormat('j M Y')]) }}
                            @if ($s->countryLabel() !== '')
                                · {{ __('Country') }}: {{ $s->countryLabel() }}
                            @endif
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

        <div class="min-w-0 xl:col-start-1 xl:row-start-1">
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
            {{-- The student is choosing filters now, so their profile's study locations are no longer applied. --}}
            <input type="hidden" name="filtered" value="1">
            <div class="space-y-4">
                <label class="block">
                    <span class="block text-sm font-medium text-ink mb-1">{{ __('Scholarship type') }}</span>
                    <select name="type" x-data @change="$el.form.requestSubmit()" class="w-full rounded-xl border-cream-dark bg-white text-ink focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('All types') }}</option>
                        <option value="full" @selected(($filters['type'] ?? '') === 'full')>{{ __('Full') }}</option>
                        <option value="partial" @selected(($filters['type'] ?? '') === 'partial')>{{ __('Partial') }}</option>
                    </select>
                </label>

                <fieldset>
                    <legend class="mb-1 block text-sm font-medium text-ink">{{ __('Where you want to study') }}</legend>
                    <div class="space-y-1.5">
                        @foreach ($regions as $region)
                            <label class="flex items-center gap-2 text-sm text-ink">
                                <input type="checkbox" name="regions[]" value="{{ $region }}"
                                    @checked(in_array($region, $selectedRegions, true))
                                    x-data @change="$el.form.requestSubmit()"
                                    class="rounded border-cream-dark text-brand-600 focus:ring-brand-500">
                                {{ __($region) }}
                            </label>
                        @endforeach
                    </div>
                    @if ($regionsFromProfile)
                        <p class="mt-1.5 text-xs text-ink-soft">{{ __('Picked from your study preferences. Untick them to see more scholarships.') }}</p>
                    @endif
                </fieldset>

                <div
                    x-data="{
                        countries: @js($countries),
                        selectedCountries: @js($selectedCountries),
                        countrySearch: '',
                        apply() { this.$nextTick(() => document.getElementById('scholarship-filter-form').requestSubmit()); },
                        get matchingCountries() {
                            const query = this.countrySearch.trim().toLowerCase();

                            return query
                                ? this.countries.filter((country) => country.toLowerCase().includes(query) && !this.selectedCountries.includes(country))
                                : [];
                        },
                    }"
                >
                    <label for="country-search" class="mb-1 block text-sm font-medium text-ink">{{ __('Specific country') }}</label>
                    <div class="relative">
                        <div class="flex min-h-11 flex-wrap items-center gap-2 rounded-xl border border-cream-dark bg-white px-3 py-2 focus-within:border-brand-500 focus-within:ring-1 focus-within:ring-brand-500">
                            <template x-for="selectedCountry in selectedCountries" :key="selectedCountry">
                                <span class="inline-flex max-w-full items-center gap-2 rounded-full bg-aura-100 py-1 ps-3 pe-1 text-sm font-medium text-aura-800">
                                    <span class="truncate" x-text="selectedCountry"></span>
                                    <button
                                        type="button"
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full hover:bg-aura-200 focus:outline-none focus:ring-2 focus:ring-brand-500"
                                        aria-label="{{ __('Remove country filter') }}"
                                        @click="selectedCountries = selectedCountries.filter((country) => country !== selectedCountry); apply()"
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
                                @keydown.enter.prevent="if (matchingCountries.length) { selectedCountries.push(matchingCountries[0]); countrySearch = ''; apply() }"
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
                                    @click="selectedCountries.push(countryOption); countrySearch = ''; apply()"
                                ></button>
                            </template>
                            <p x-show="matchingCountries.length === 0" class="px-3 py-2 text-sm text-ink-soft">
                                {{ __('No countries found') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <p class="mt-3 text-xs text-ink-soft">{{ __('Filters apply as soon as you change them.') }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <noscript>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-aura-gradient px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        {{ __('Apply filters') }}
                    </button>
                </noscript>
                @if (! empty($filters['search']) || ! empty($filters['type']) || ! empty($selectedCountries) || ! empty($selectedRegions) || ! empty($filters['location']))
                    <a href="{{ route('scholarships.index', ['view' => $filters['view'] ?? 'all', 'filtered' => 1]) }}" class="text-sm font-semibold text-brand-700 hover:text-brand-900">{{ __('Clear filters') }}</a>
                @endif
            </div>
        </form>

        <div>
            {{-- Count on the left, sort fixed on the right; the explanation sits on its own line so the sort never moves. --}}
            <div class="mb-1 flex items-center justify-between gap-3">
                <p class="min-w-0 text-sm text-ink-soft">
                    {{ trans_choice('{1} :count scholarship found|[0,*] :count scholarships found', $results->total()) }}
                </p>
                <label class="flex shrink-0 items-center gap-2 text-sm">
                    <span class="font-medium text-ink">{{ __('Sort by') }}</span>
                    <select name="sort" form="scholarship-filter-form" x-data @change="$el.form.submit()"
                        class="rounded-xl border-cream-dark bg-white py-1.5 text-sm text-ink focus:border-brand-500 focus:ring-brand-500">
                        <option value="best" @selected($sort === 'best')>{{ __('Best match') }}</option>
                        <option value="deadline" @selected($sort === 'deadline')>{{ __('Closing soonest') }}</option>
                        <option value="name" @selected($sort === 'name')>{{ __('Name (A to Z)') }}</option>
                    </select>
                </label>
            </div>
            <p class="mb-4 min-h-[1rem] text-xs text-ink-soft">
                @if ($sort === 'best' && $hasPreferences)
                    {{ __('Best match: highest match with your preferences first.') }}
                @endif
            </p>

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
            <div class="mt-2 space-y-4">
                @foreach ($results as $item)
                    @php
                        $scholarship = $item['scholarship'];
                        $days = $scholarship->days_until_deadline;
                        $urgent = $days !== null && $days <= 7;
                    @endphp
                    <article class="flex gap-4 rounded-3xl bg-white p-5 ring-1 ring-cream-dark shadow-sm transition hover:shadow-md sm:gap-5 sm:p-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 class="font-display text-lg font-bold leading-snug text-ink sm:text-xl">
                                        <a href="{{ route('scholarships.show', $scholarship) }}" class="transition hover:text-brand-700">{{ $scholarship->name }}</a>
                                    </h2>
                                    <p class="mt-0.5 truncate text-sm text-ink-soft">
                                        {{ $scholarship->provider }}
                                        @if ($scholarship->countryLabel() !== '')
                                            · {{ __('Country') }}: {{ $scholarship->countryLabel() }}
                                        @endif
                                        @if ($scholarship->scholarship_category)
                                            · {{ __($scholarship->scholarship_category) }}
                                        @endif
                                        @if ($scholarship->scholarship_type)
                                            · {{ $scholarship->scholarship_type === 'full' ? __('Full funding') : __('Partial funding') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="-mr-1 -mt-1 shrink-0">
                                    <x-scholarship-bookmark :scholarship="$scholarship" :is-saved="$scholarship->is_saved" />
                                </div>
                            </div>

                            {{-- Eligibility (from EligibilityService) and the preference-fit pill. --}}
                            @if ($hasProfile)
                                <x-scholarship-match :scholarship="$scholarship" :result="$item['result']" :preference="$item['preference']" />
                            @endif

                            <div class="mt-4 flex flex-col gap-3 border-t border-cream-dark pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-ink-soft">
                                    <span class="text-sm font-bold {{ $urgent ? 'text-clay-600' : 'text-brand-700' }}">
                                        @if ($days === null)
                                            {{ __('Applications are open') }}
                                        @elseif ($days > 0)
                                            {{ __(':count days remaining', ['count' => $days]) }}
                                        @elseif ($days === 0)
                                            {{ __('Application deadline is today!') }}
                                        @else
                                            {{ __('Applications are closed') }}
                                        @endif
                                    </span>
                                    <span class="ml-1 whitespace-nowrap">· {{ __('Deadline') }} {{ $scholarship->deadline?->translatedFormat('j M Y') ?? __('Not specified') }}</span>
                                    @if ($scholarship->announcement_date)
                                        <span class="whitespace-nowrap">· {{ __('Results') }} {{ $scholarship->announcement_date->translatedFormat('j M Y') }}</span>
                                    @endif
                                </p>

                                {{-- Accessibility data for automated tests --}}
                                <div class="sr-only">
                                    {{ __('Minimum GPA:') }} {{ $scholarship->min_gpa ?? $scholarship->eligibility?->min_gpa ?? __('N/A') }}
                                    {{ __('Open date:') }} {{ $scholarship->open_date?->translatedFormat('j M Y') ?? __('N/A') }}
                                </div>

                                <div class="flex shrink-0 gap-2">
                                    <a href="{{ $scholarship->apply_url }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex h-9 items-center gap-1 whitespace-nowrap rounded-full border border-brand-600 px-4 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                        {{ __('Official site') }}
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                    <a href="{{ route('scholarships.show', $scholarship) }}"
                                        class="inline-flex h-9 items-center rounded-full bg-aura-gradient px-5 text-xs font-semibold text-white shadow-sm transition hover:brightness-105">
                                        {{ __('Apply') }}<span class="sr-only"> {{ __('View detail') }}</span>
                                    </a>
                                </div>
                            </div>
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
    </div>
</x-app-layout>
