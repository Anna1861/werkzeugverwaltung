<x-guest-layout>
    <h1 class="mb-6 text-title">Neues Passwort festlegen</h1>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" class="mt-1" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-field-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" class="mt-1" type="password" name="password" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-input id="password_confirmation" class="mt-1" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <x-button class="w-full">{{ __('Reset Password') }}</x-button>
    </form>
</x-guest-layout>
