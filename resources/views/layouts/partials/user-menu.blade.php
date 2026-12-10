<x-dropdown-link :href="route('profile.edit')" icon="user">Profil</x-dropdown-link>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <x-dropdown-link as="button" icon="log-out">Abmelden</x-dropdown-link>
</form>
