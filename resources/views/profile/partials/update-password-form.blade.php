<x-panel :title="__('Update Password')">
    <p class="mb-4 text-body text-ink-secondary">{{ __('Ensure your account is using a long, random password to stay secure.') }}</p>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div>
            <x-label for="update_password_current_password" :value="__('Current Password')" />
            <x-input id="update_password_current_password" name="current_password" type="password" class="mt-1" autocomplete="current-password" />
            <x-field-error class="mt-1" :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div>
            <x-label for="update_password_password" :value="__('New Password')" />
            <x-input id="update_password_password" name="password" type="password" class="mt-1" autocomplete="new-password" />
            <x-field-error class="mt-1" :messages="$errors->updatePassword->get('password')" />
        </div>

        <div>
            <x-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1" autocomplete="new-password" />
            <x-field-error class="mt-1" :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div class="flex items-center gap-4 border-t border-divider pt-4">
            <x-button>Passwort ändern</x-button>
            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)"
                    class="text-body text-success" role="status">Passwort geändert.</p>
            @endif
        </div>
    </form>
</x-panel>
