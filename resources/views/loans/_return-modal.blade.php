{{-- Modal "Rücknahme bestätigen" für $loan; bei Validierungsfehlern (old loan_id) wieder offen --}}
@php
    $hasErrors = $errors->any() && (int) old('loan_id') === $loan->id;
@endphp

<x-modal :name="'return-'.$loan->id" title="Rücknahme bestätigen" :show="$hasErrors">
    <form method="POST" action="{{ route('loans.confirm-return', $loan) }}">
        @csrf
        <input type="hidden" name="loan_id" value="{{ $loan->id }}">
        <div class="space-y-4 px-5 py-4">
            <p class="text-body text-ink-secondary">
                Gerät <span class="font-medium tabular-nums text-ink">{{ $loan->device->inventory_number }}</span> {{ $loan->device->name }}
                von <span class="font-medium text-ink">{{ $loan->user->name }}</span> zurücknehmen.
            </p>
            <div>
                <x-label :for="'return_notes_'.$loan->id" value="Notiz zu Zustand und Zubehör" />
                <x-textarea :id="'return_notes_'.$loan->id" name="return_notes" rows="3" class="mt-1.5"
                    :aria-invalid="$hasErrors && $errors->has('return_notes') ? 'true' : null">{{ $hasErrors ? old('return_notes') : '' }}</x-textarea>
                @if ($hasErrors)
                    <x-field-error class="mt-1.5" :messages="$errors->get('return_notes')" />
                @endif
            </div>
            <label class="flex min-h-10 items-center gap-3">
                <input type="checkbox" name="defective" value="1" class="h-4 w-4 rounded border-ink-muted text-primary focus:ring-primary"
                    @checked($hasErrors && old('defective'))>
                <span class="text-body">Gerät ist defekt</span>
            </label>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-divider px-5 py-4 sm:flex-row sm:justify-end">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'return-{{ $loan->id }}')">Abbrechen</x-button>
            <x-button>Rücknahme bestätigen</x-button>
        </div>
    </form>
</x-modal>
