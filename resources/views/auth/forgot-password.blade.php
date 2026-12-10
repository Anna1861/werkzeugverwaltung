<x-guest-layout>
    <h1 class="mb-2 text-title">Passwort zurücksetzen</h1>
    <p class="mb-4 text-body text-ink-secondary">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus />
            <x-field-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <x-button class="w-full">{{ __('Email Password Reset Link') }}</x-button>

        <p class="text-center text-body"><a href="{{ route('login') }}">Zurück zur Anmeldung</a></p>
    </form>
</x-guest-layout>
