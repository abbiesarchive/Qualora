@php
    $selectClass = 'mt-1 block w-full rounded-xl border-cream-dark bg-white shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<section>
    <header>
        <h2 class="font-display text-xl font-semibold text-ink">
            {{ __('What are you looking for?') }}
        </h2>

        <p class="mt-1 text-sm text-ink-soft">
            {{ __('Optional. This only helps us suggest scholarships that fit your interests. It is not an application, and it never decides whether you may be eligible.') }}
        </p>
    </header>

    {{-- These fields belong to #profile-form, so the one floating Save button saves them too. --}}
    <div class="mt-6 space-y-6">
        <fieldset>
            <legend class="block font-medium text-sm text-ink">{{ __('Fields of interest') }}</legend>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Pick as many as you like, or none for no preference.') }}</p>
            @php($picked = (array) old('study_field_categories', $studyPlan?->study_field_categories ?? []))
            {{-- Sent when nothing is ticked, so clearing every chip saves "no preference". --}}
            <input type="hidden" name="study_field_categories[]" value="" form="profile-form">
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Models\UserStudyPlan::FIELDS as $option)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="study_field_categories[]" value="{{ $option }}" form="profile-form" class="peer sr-only" @checked(in_array($option, $picked, true))>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm ring-1 ring-cream-dark bg-white text-ink-soft transition hover:bg-cream peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                            {{ __($option) }}
                        </span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="[...$errors->get('study_field_categories'), ...collect($errors->get('study_field_categories.*'))->flatten()->all()]" />
        </fieldset>

        <fieldset>
            <legend class="block font-medium text-sm text-ink">{{ __('Where would you like to study?') }}</legend>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Pick every place you would consider.') }}</p>
            @php($picked = (array) old('preferred_countries', $studyPlan?->preferred_countries ?? []))
            {{-- Sent when nothing is ticked, so clearing every chip saves "no preference". --}}
            <input type="hidden" name="preferred_countries[]" value="" form="profile-form">
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Models\UserStudyPlan::LOCATIONS as $option)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="preferred_countries[]" value="{{ $option }}" form="profile-form" class="peer sr-only" @checked(in_array($option, $picked, true))>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm ring-1 ring-cream-dark bg-white text-ink-soft transition hover:bg-cream peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                            {{ __($option) }}
                        </span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="[...$errors->get('preferred_countries'), ...collect($errors->get('preferred_countries.*'))->flatten()->all()]" />
        </fieldset>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label for="preferred_funding" :value="__('Funding you are looking for')" />
                <select id="preferred_funding" name="preferred_funding" form="profile-form" class="{{ $selectClass }}">
                    <option value="">{{ __('No preference') }}</option>
                    @foreach (\App\Models\UserStudyPlan::FUNDING as $value => $label)
                        <option value="{{ $value }}" @selected(old('preferred_funding', $studyPlan?->preferred_funding) === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('preferred_funding')" />
            </div>
        </div>
    </div>
</section>
