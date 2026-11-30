<x-app-layout>
    <x-account-hero :user="$user" :eyebrow="__('Account settings')" :title="$user->name"
        :subtitle="__('Your sign-in details and password. You can delete your account and all its data at any time.')">
        <div class="rounded-2xl bg-white/80 px-4 py-3 text-sm ring-1 ring-cream-dark backdrop-blur">
            <p class="text-xs text-ink-soft">{{ __('Signed in as') }}</p>
            <p class="font-semibold text-ink">{{ $user->email }}</p>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Member since :date', ['date' => $user->created_at?->translatedFormat('F Y')]) }}</p>
        </div>
    </x-account-hero>

    <div class="pt-2 pb-16">
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-2 lg:items-start">
            <div class="rounded-3xl bg-white p-6 sm:p-8 ring-1 ring-cream-dark shadow-sm">
                <div class="max-w-xl">
                    @include('account.partials.update-account-information-form')
                </div>
            </div>

            <div class="rounded-3xl bg-white p-6 sm:p-8 ring-1 ring-cream-dark shadow-sm">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="rounded-3xl bg-clay-100/40 p-6 sm:p-8 ring-1 ring-clay-100 lg:col-span-2">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
