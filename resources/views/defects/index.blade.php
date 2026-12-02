<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Defekte</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            {{-- Filter --}}
            <nav class="flex flex-wrap gap-2" aria-label="Statusfilter">
                @php($tabs = ['' => 'Alle'] + collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all())
                @foreach ($tabs as $value => $label)
                    @php($active = ($currentStatus?->value ?? '') === $value)
                    <a href="{{ route('defects.index', array_filter(['status' => $value])) }}"
                        @class([
                            'rounded-full px-4 py-2 text-sm font-medium border',
                            'bg-gray-800 text-white border-gray-800' => $active,
                            'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' => ! $active,
                        ])
                        @if ($active) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            @forelse ($reports as $report)
                <article class="bg-white shadow-sm rounded-lg p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('devices.show', $report->device) }}" class="text-sm font-mono text-indigo-600 hover:underline">{{ $report->device->inventory_number }}</a>
                            <div class="font-medium text-gray-900">{{ $report->device->name }}</div>
                            <div class="text-sm text-gray-500">
                                #{{ $report->id }} · gemeldet von {{ $report->reporter->name }} am {{ $report->created_at->format('d.m.Y') }}
                                @if ($report->resolved_at)
                                    · erledigt von {{ $report->resolver?->name }} am {{ $report->resolved_at->format('d.m.Y') }}
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($report->device->trashed())
                                <span class="text-xs text-gray-500">Gerät gelöscht</span>
                            @endif
                            <x-status-badge :status="$report->status" />
                        </div>
                    </div>
                    <p class="text-gray-800 whitespace-pre-line">{{ $report->description }}</p>
                    @include('defects._status-actions')
                </article>
            @empty
                <div class="bg-white shadow-sm rounded-lg p-6 text-gray-600">Keine Defektmeldungen.</div>
            @endforelse

            <div>{{ $reports->links() }}</div>
        </div>
    </div>
</x-app-layout>
