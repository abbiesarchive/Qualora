@php
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    <div class="relative overflow-hidden">
        <div class="absolute inset-0 bg-aura-glow pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
            <p class="text-sm font-semibold text-aura-700">{{ __('Your dashboard') }}</p>
            <h1 class="mt-1 font-display text-3xl sm:text-4xl font-semibold tracking-tight">
                {{ __('Welcome, :name.', ['name' => $firstName]) }}
            </h1>
            <p class="mt-2 text-ink-soft max-w-xl">
                {{ $completePercent === 100
                    ? __('Your profile looks complete. You may be eligible for more than you think.')
                    : __('Tell us a little about yourself and we will look at the whole picture. Every field is optional.') }}
            </p>
        </div>
    </div>

    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pb-6">
        {{-- Profile completeness --}}
        <section class="rounded-2xl bg-white ring-1 ring-cream-dark p-5 shadow-sm"
            aria-labelledby="profile-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="profile-heading" class="font-display text-xl font-semibold text-ink">{{ __('Your profile') }}</h2>
                <span class="text-sm font-semibold text-brand-700">{{ __(':percent% filled in', ['percent' => $completePercent]) }}</span>
            </div>

            <div class="mt-3 h-2 rounded-full bg-cream-dark overflow-hidden" role="progressbar"
                aria-valuenow="{{ $completePercent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-aura-gradient" style="width: {{ $completePercent }}%"></div>
            </div>

            @if ($missing->isNotEmpty())
                <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <ul class="flex flex-wrap items-center gap-2">
                            <li class="text-sm text-ink-soft">{{ __('Not added yet:') }}</li>
                            @foreach ($missing as $label)
                                <li class="rounded-full bg-aura-100 text-aura-700 text-xs font-medium px-3 py-1">
                                    {{ __($label) }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-ink-soft">{{ __("Rules we can't check yet stay \"unknown\", never failed.") }}</p>
                    </div>
                    <a href="{{ route('profile.edit') }}"
                        class="inline-flex shrink-0 items-center justify-center self-start px-5 py-2.5 bg-aura-gradient rounded-full font-semibold text-sm text-white shadow-sm shadow-brand-500/30 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-white sm:self-center">
                        {{ $hasProfile ? __('Update my skills') : __('Add my skills') }}
                    </a>
                </div>
            @else
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-sage-800">{{ __('All set. Nothing is missing.') }}</p>
                    <a href="{{ route('profile.edit') }}"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-aura-gradient rounded-full font-semibold text-sm text-white shadow-sm shadow-brand-500/30 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-white">
                        {{ $hasProfile ? __('Update my skills') : __('Add my skills') }}
                    </a>
                </div>
            @endif
        </section>

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <section class="flex min-h-[8rem] flex-col justify-between rounded-2xl border-t-4 border-brand-500 bg-white p-5 ring-1 ring-cream-dark shadow-sm"
                aria-labelledby="applications-total-heading">
                <h2 id="applications-total-heading" class="text-sm font-semibold text-ink-soft">{{ __('Total applications') }}</h2>
                <p class="font-display text-4xl font-semibold text-brand-700">{{ $applicationCounts['total'] }}</p>
            </section>
            <section class="flex min-h-[8rem] flex-col justify-between rounded-2xl border-t-4 border-sage-500 bg-white p-5 ring-1 ring-cream-dark shadow-sm"
                aria-labelledby="applications-accepted-heading">
                <h2 id="applications-accepted-heading" class="text-sm font-semibold text-ink-soft">{{ __('Accepted') }}</h2>
                <p class="font-display text-4xl font-semibold text-sage-800">{{ $applicationCounts['accepted'] }}</p>
            </section>
            <section class="flex min-h-[8rem] flex-col justify-between rounded-2xl border-t-4 border-clay-500 bg-white p-5 ring-1 ring-cream-dark shadow-sm"
                aria-labelledby="applications-rejected-heading">
                <h2 id="applications-rejected-heading" class="text-sm font-semibold text-ink-soft">{{ __('Not selected') }}</h2>
                <p class="font-display text-4xl font-semibold text-clay-700">{{ $applicationCounts['rejected'] }}</p>
            </section>
        </div>
    </div>

    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        @include('applications.tracker')
    </div>
</x-app-layout>
