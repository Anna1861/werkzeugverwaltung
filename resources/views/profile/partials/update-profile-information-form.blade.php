<x-panel :title="__('Profile Information')">
    <p class="mb-4 text-body text-ink-secondary">{{ __("Update your account's profile information and email address.") }}</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div>
            <x-label for="name" :value="__('Name')" />
            <x-input id="name" name="name" type="text" class="mt-1" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-field-error class="mt-1" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" name="email" type="email" class="mt-1" :value="old('email', $user->email)" required autocomplete="username" />
            <x-field-error class="mt-1" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 text-body text-ink">
                    {{ __('Your email address is unverified.') }}
                    <button form="send-verification" class="text-primary underline hover:text-primary-hover">
                        {{ __('Click here to re-send the verification email.') }}
                    </button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 text-body font-medium text-success">
                        {{ __('A new verification link has been sent to your email address.') }}
                    </p>
                @endif
            @endif
        </div>

        <div class="flex items-center gap-4 border-t border-divider pt-4">
            <x-button>Profil speichern</x-button>
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)"
                    class="text-body text-success" role="status">Profil gespeichert.</p>
            @endif
        </div>
    </form>
</x-panel>
