<section>
    <header>
        <h2 class="font-display text-xl font-semibold text-ink">
            {{ __('Name') }}
        </h2>

        <p class="mt-1 text-sm text-ink-soft">
            {{ __('Update your name and student information used for scholarship recommendations.') }}
        </p>
    </header>

    <form id="profile-form" method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div class="border-t border-cream-dark pt-6">
            <h3 class="font-display text-xl font-semibold text-ink">{{ __('Student Information') }}</h3>
            <p class="mt-1 text-sm text-ink-soft">{{ __('These details are optional and can be updated at any time.') }}</p>

            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                <div>
                    <x-input-label for="academic_status" :value="__('Where are you now?')" />
                    <select id="academic_status" name="academic_status" class="mt-1 block w-full rounded-xl border-cream-dark bg-white shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('Select your status') }}</option>
                        @foreach (\App\Models\Profile::ACADEMIC_STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('academic_status', $profile?->academic_status) === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('academic_status')" />
                </div>

                <div>
                    <x-input-label for="target_degree" :value="__('Degree you want a scholarship for')" />
                    <select id="target_degree" name="target_degree" class="mt-1 block w-full rounded-xl border-cream-dark bg-white shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('Select a degree') }}</option>
                        @foreach (\App\Models\Profile::TARGET_DEGREES as $value => $label)
                            <option value="{{ $value }}" @selected(old('target_degree', $profile?->target_degree) === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('target_degree')" />
                </div>

                <div>
                    <x-input-label for="campus" :value="__('Campus')" />
                    <x-text-input id="campus" name="campus" type="text" class="mt-1 block w-full" :value="old('campus', $profile?->campus)" maxlength="255" />
                    <x-input-error class="mt-2" :messages="$errors->get('campus')" />
                </div>

                <div>
                    <x-input-label for="major" :value="__('Major')" />
                    <x-text-input id="major" name="major" type="text" class="mt-1 block w-full" :value="old('major', $profile?->major)" maxlength="255" />
                    <x-input-error class="mt-2" :messages="$errors->get('major')" />
                </div>

                <div>
                    <x-input-label for="gpa" :value="__('GPA (4.0 scale)')" />
                    <p class="text-xs text-ink-soft">{{ __('Your current GPA if you are still in S1, otherwise your final GPA.') }}</p>
                    <x-text-input id="gpa" name="gpa" type="number" min="0" max="4" step="0.01" class="mt-1 block w-full" :value="old('gpa', $profile?->gpa)" />
                    <x-input-error class="mt-2" :messages="$errors->get('gpa')" />
                </div>

                <div>
                    <x-input-label for="age" :value="__('Age')" />
                    <x-text-input id="age" name="age" type="number" min="15" max="60" class="mt-1 block w-full" :value="old('age', $profile?->age)" />
                    <x-input-error class="mt-2" :messages="$errors->get('age')" />
                </div>

                <div>
                    <x-input-label for="nationality" :value="__('Nationality')" />
                    <x-text-input id="nationality" name="nationality" type="text" class="mt-1 block w-full" :value="old('nationality', $profile?->nationality)" maxlength="255" />
                    <x-input-error class="mt-2" :messages="$errors->get('nationality')" />
                </div>

                <div>
                    <x-input-label for="work_experience_years" :value="__('Years of full-time work experience')" />
                    <x-text-input id="work_experience_years" name="work_experience_years" type="number" min="0" max="50" step="0.5" class="mt-1 block w-full" :value="old('work_experience_years', $profile?->work_experience_years)" />
                    <p class="mt-1 text-xs text-ink-soft">{{ __('Use 0 if you have not worked yet. Some scholarships, like Chevening, ask for work experience.') }}</p>
                    <x-input-error class="mt-2" :messages="$errors->get('work_experience_years')" />
                </div>

                <div>
                    <x-input-label for="is_civil_servant" :value="__('Are you a civil servant (ASN)?')" />
                    @php($civilServant = (string) old('is_civil_servant', $profile?->is_civil_servant === null ? '' : (int) $profile->is_civil_servant))
                    <select id="is_civil_servant" name="is_civil_servant" class="mt-1 block w-full rounded-xl border-cream-dark bg-white shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="" @selected($civilServant === '')>{{ __('Not sure / prefer not to say') }}</option>
                        <option value="1" @selected($civilServant === '1')>{{ __('Yes') }}</option>
                        <option value="0" @selected($civilServant === '0')>{{ __('No') }}</option>
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('is_civil_servant')" />
                </div>

                <div>
                    <x-input-label for="has_financial_need" :value="__('Do you have financial need?')" />
                    @php($financialNeed = (string) old('has_financial_need', $profile?->has_financial_need === null ? '' : (int) $profile->has_financial_need))
                    <select id="has_financial_need" name="has_financial_need" class="mt-1 block w-full rounded-xl border-cream-dark bg-white shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="" @selected($financialNeed === '')>{{ __('Prefer not to say') }}</option>
                        <option value="1" @selected($financialNeed === '1')>{{ __('Yes') }}</option>
                        <option value="0" @selected($financialNeed === '0')>{{ __('No') }}</option>
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('has_financial_need')" />
                </div>

            </div>
        </div>
    </form>
</section>
