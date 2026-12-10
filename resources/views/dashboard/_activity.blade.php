{{-- Letzte Ereignisse (Ausleihen, Defekte, Prüfungen), $activity aus dem DashboardController --}}
@if ($activity->isEmpty())
    <x-empty-state icon="history" title="Noch keine Aktivität" text="Ausleihen, Defektmeldungen und Prüfungen erscheinen hier." class="!py-6" />
@else
    <ol>
        @foreach ($activity as $event)
            <x-timeline-item :icon="$event['icon']" :tone="$event['tone']" :time="$event['at']" :last="$loop->last">
                @if ($event['device']->trashed())
                    <span class="font-semibold tabular-nums">{{ $event['device']->inventory_number }}</span>
                @else
                    <a href="{{ route('devices.show', $event['device']) }}" class="font-semibold tabular-nums">{{ $event['device']->inventory_number }}</a>
                @endif
                {{ $event['device']->name }} <span class="text-ink-secondary">{{ $event['action'] }}</span>
                <x-slot:meta>{{ $event['user']?->name }}</x-slot:meta>
            </x-timeline-item>
        @endforeach
    </ol>
@endif
