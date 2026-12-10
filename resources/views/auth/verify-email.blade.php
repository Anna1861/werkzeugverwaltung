<x-guest-layout>
    <h1 class="mb-2 text-title">E-Mail-Adresse bestätigen</h1>
    <p class="mb-4 text-body text-ink-secondary">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-4" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>{{ __('Resend Verification Email') }}</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="ghost">{{ __('Log Out') }}</x-button>
        </form>
    </div>
</x-guest-layout>
