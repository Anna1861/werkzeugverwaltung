{{-- Modal "Anfrage ablehnen" für $loan (Lager-Seite und Gerätedetails) --}}
<x-modal :name="'reject-'.$loan->id" title="Anfrage ablehnen">
    <form method="POST" action="{{ route('loans.reject', $loan) }}">
        @csrf
        <p class="px-5 py-4 text-body text-ink-secondary">
            Möchten Sie die Anfrage von <span class="font-medium text-ink">{{ $loan->user->name }}</span>
            für Gerät <span class="font-medium tabular-nums text-ink">{{ $loan->device->inventory_number }}</span> {{ $loan->device->name }} ablehnen?
        </p>
        <div class="flex flex-col-reverse gap-2 border-t border-divider px-5 py-4 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reject-{{ $loan->id }}')">Abbrechen</x-button>
            <x-button variant="danger">Anfrage ablehnen</x-button>
        </div>
    </form>
</x-modal>
