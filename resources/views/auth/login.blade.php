<x-guest-layout>
    <h1 class="text-title">Anmelden</h1>
    <p class="mb-6 mt-1 text-body text-ink-secondary">Melden Sie sich mit Ihrem Anmeldenamen oder Ihrer E-Mail-Adresse an.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="login" value="Anmeldename oder E-Mail" />
            <x-input id="login" class="mt-1" type="text" name="login" :value="old('login')" required autofocus
                autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="vorname.nachname"
                :aria-invalid="$errors->has('login') ? 'true' : null" />
            <x-field-error :messages="$errors->get('login')" class="mt-1" />
        </div>

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" class="mt-1" type="password" name="password" required autocomplete="current-password" />
            <x-field-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <label for="remember_me" class="inline-flex min-h-10 items-center gap-3">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-ink-muted text-primary focus:ring-primary">
            <span class="text-body">{{ __('Remember me') }}</span>
        </label>

        <x-button class="w-full">Anmelden</x-button>

        @if (Route::has('password.request'))
            <p class="text-center text-body">
                <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
