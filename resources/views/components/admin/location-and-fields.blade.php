@props([
    'prefix' => '',          // '' for the admin form, 'items[3]' for an import row
    'countries' => [],       // allowed country names
    'pickedCountries' => [],
    'anyCountry' => false,
    'pickedFields' => [],
    'inputClass' => 'w-full rounded-xl border-cream-dark focus:border-brand-500 focus:ring-brand-500',
    'labelClass' => 'mb-1 block text-sm font-medium',
])

@php
    $name = fn (string $field) => $prefix === '' ? $field : "{$prefix}[{$field}]";
    $errorKey = fn (string $field) => trim(str_replace(['[', ']'], ['.', ''], $prefix).'.'.$field, '.');
@endphp

<div {{ $attributes->merge(['class' => 'sm:col-span-2 grid gap-4']) }}
    x-data="{
        any: @js((bool) $anyCountry),
        picked: @js(array_values((array) $pickedCountries)),
        all: @js(array_values($countries)),
        search: '',
        get matches() {
            const q = this.search.trim().toLowerCase();
            return q === '' ? [] : this.all.filter(c => c.toLowerCase().includes(q) && !this.picked.includes(c)).slice(0, 8);
        },
        add(c) { this.picked.push(c); this.search = ''; },
    }">
    <fieldset>
        <legend class="{{ $labelClass }}">Where can the scholarship be used? *</legend>
        <label class="mt-1 inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="{{ $name('any_country') }}" value="1" x-model="any" class="rounded border-cream-dark text-brand-600 focus:ring-brand-500">
            Any country: the student chooses (e.g. LPDP pays for any university that admits them)
        </label>

        <div x-show="!any" class="mt-2">
            <div class="flex flex-wrap gap-2">
                <template x-for="c in picked" :key="c">
                    <span class="inline-flex items-center gap-1 rounded-full bg-brand-100 px-3 py-1 text-xs font-medium text-brand-800">
                        <span x-text="c"></span>
                        <button type="button" class="text-brand-700 hover:text-brand-900" :aria-label="'Remove ' + c" @click="picked = picked.filter(x => x !== c)">&times;</button>
                        <input type="hidden" name="{{ $name('study_countries') }}[]" :value="c">
                    </span>
                </template>
            </div>
            <div class="relative mt-2">
                <input type="text" x-model="search" placeholder="Type to add a country (add as many as apply)" class="{{ $inputClass }}"
                    @keydown.enter.prevent="matches.length && add(matches[0])">
                <ul x-show="matches.length" x-cloak class="absolute z-10 mt-1 w-full overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-cream-dark">
                    <template x-for="c in matches" :key="c">
                        <li><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-cream" x-text="c" @click="add(c)"></button></li>
                    </template>
                </ul>
            </div>
        </div>
        @error($errorKey('study_countries'))<p class="mt-1 text-xs text-clay-700">Pick at least one country, or tick "Any country".</p>@enderror
        @error($errorKey('study_countries').'.*')<p class="mt-1 text-xs text-clay-700">{{ $message }}</p>@enderror
    </fieldset>

    <fieldset>
        <legend class="{{ $labelClass }}">Fields of study (none ticked = open to all fields)</legend>
        <div class="mt-1 flex flex-wrap gap-2">
            @foreach (\App\Models\UserStudyPlan::FIELDS as $field)
                <label class="cursor-pointer">
                    <input type="checkbox" name="{{ $name('study_field_categories') }}[]" value="{{ $field }}" class="peer sr-only" @checked(in_array($field, (array) $pickedFields, true))>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs ring-1 ring-cream-dark bg-white text-ink-soft hover:bg-cream peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $field }}</span>
                </label>
            @endforeach
        </div>
        @error($errorKey('study_field_categories').'.*')<p class="mt-1 text-xs text-clay-700">{{ $message }}</p>@enderror
    </fieldset>
</div>
