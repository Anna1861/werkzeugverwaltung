<x-app-layout>
    <x-slot:title>Profil</x-slot:title>
    <x-page-header title="Profil" subtitle="Verwalten Sie Ihre Kontodaten und Ihr Passwort." />

    <div class="max-w-2xl space-y-6">
        @include('profile.partials.update-profile-information-form')
        @include('profile.partials.update-password-form')
    </div>
</x-app-layout>
