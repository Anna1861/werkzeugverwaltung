<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Meine Geräte</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <section>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Ausgeliehen ({{ $issued->count() }})</h3>
                @forelse ($issued as $loan)
                    <article class="bg-white shadow-sm rounded-lg p-4 mb-3">
                        <a href="{{ route('devices.show', $loan->device) }}" class="block">
                            <div class="text-xs font-mono text-gray-500">{{ $loan->device->inventory_number }}</div>
                            <div class="font-medium text-gray-900">{{ $loan->device->name }}</div>
                        </a>
                        <div class="mt-1 text-sm text-gray-600">
                            Seit {{ $loan->issued_at->format('d.m.Y') }}@if ($loan->purpose) · {{ $loan->purpose }}@endif
                        </div>
                        <div class="mt-3">
                            @if ($loan->return_requested_at)
                                <div class="rounded-md bg-blue-50 p-3 text-sm text-blue-800">
                                    Rückgabe gemeldet am {{ $loan->return_requested_at->format('d.m.Y') }} – bitte im Lager abgeben.
                                </div>
                            @else
                                <form method="POST" action="{{ route('loans.request-return', $loan) }}">
                                    @csrf
                                    <x-action-button class="w-full sm:w-auto">Rückgabe melden</x-action-button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-gray-600">Sie haben aktuell keine Geräte ausgeliehen.</p>
                @endforelse
            </section>

            <section>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Offene Anfragen ({{ $requested->count() }})</h3>
                @forelse ($requested as $loan)
                    <article class="bg-white shadow-sm rounded-lg p-4 mb-3">
                        <a href="{{ route('devices.show', $loan->device) }}" class="block">
                            <div class="text-xs font-mono text-gray-500">{{ $loan->device->inventory_number }}</div>
                            <div class="font-medium text-gray-900">{{ $loan->device->name }}</div>
                        </a>
                        <div class="mt-1 text-sm text-gray-600">
                            Angefragt am {{ $loan->requested_at->format('d.m.Y') }}@if ($loan->purpose) · {{ $loan->purpose }}@endif
                            – wartet auf Ausgabe im Lager.
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-gray-600">Keine offenen Anfragen.</p>
                @endforelse
            </section>

            <a href="{{ route('devices.index') }}" class="inline-block text-indigo-600 hover:underline">Gerät suchen und ausleihen →</a>
        </div>
    </div>
</x-app-layout>
