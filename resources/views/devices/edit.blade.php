<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Gerät bearbeiten: {{ $device->inventory_number }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-6">
                <form method="POST" action="{{ route('devices.update', $device) }}">
                    @method('PUT')
                    @include('devices._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
