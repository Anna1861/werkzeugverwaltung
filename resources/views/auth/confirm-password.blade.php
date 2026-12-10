<x-guest-layout>
    <h1 class="mb-2 text-title">Passwort bestätigen</h1>
    <p class="mb-4 text-body text-ink-secondary">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" class="mt-1" type="password" name="password" required autocomplete="current-password" />
            <x-field-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <x-button class="w-full">{{ __('Confirm') }}</x-button>
    </form>
</x-guest-layout>
