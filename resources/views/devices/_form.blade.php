@csrf

<div class="space-y-6" x-data="{ inspection: @js((bool) old('requires_inspection', $device->requires_inspection)) }">
    <x-panel title="Allgemein" icon="package">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-label for="inventory_number" value="Inventarnummer" hint="*" />
                <x-input id="inventory_number" name="inventory_number" class="mt-1.5 tabular-nums" required
                    :value="old('inventory_number', $device->inventory_number)" placeholder="ET-0001"
                    :aria-invalid="$errors->has('inventory_number') ? 'true' : null" />
                <x-field-error class="mt-1.5" :messages="$errors->get('inventory_number')" />
            </div>

            <div>
                <x-label for="category_id" value="Kategorie" hint="*" />
                <x-select id="category_id" name="category_id" class="mt-1.5" required
                    :aria-invalid="$errors->has('category_id') ? 'true' : null">
                    <option value="">Bitte wählen</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $device->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select>
                <x-field-error class="mt-1.5" :messages="$errors->get('category_id')" />
            </div>

            <div class="sm:col-span-2">
                <x-label for="name" value="Bezeichnung" hint="*" />
                <x-input id="name" name="name" class="mt-1.5" required :value="old('name', $device->name)"
                    :aria-invalid="$errors->has('name') ? 'true' : null" />
                <x-field-error class="mt-1.5" :messages="$errors->get('name')" />
            </div>

            @foreach (['manufacturer' => 'Hersteller', 'model' => 'Modell', 'serial_number' => 'Seriennummer'] as $field => $label)
                <div>
                    <x-label :for="$field" :value="$label" />
                    <x-input :id="$field" :name="$field" @class(['mt-1.5', 'tabular-nums' => $field === 'serial_number']) :value="old($field, $device->$field)"
                        :aria-invalid="$errors->has($field) ? 'true' : null" />
                    <x-field-error class="mt-1.5" :messages="$errors->get($field)" />
                </div>
            @endforeach
        </div>
    </x-panel>

    <x-panel title="Standort" icon="map-pin">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-label for="storage_location" value="Lagerort" />
                <x-input id="storage_location" name="storage_location" class="mt-1.5" :value="old('storage_location', $device->storage_location)"
                    placeholder="z. B. Regal A3" :aria-invalid="$errors->has('storage_location') ? 'true' : null" />
                <x-field-error class="mt-1.5" :messages="$errors->get('storage_location')" />
            </div>

            <div class="sm:col-span-2">
                <x-label for="notes" value="Notizen" />
                <x-textarea id="notes" name="notes" rows="3" class="mt-1.5">{{ old('notes', $device->notes) }}</x-textarea>
                <x-field-error class="mt-1.5" :messages="$errors->get('notes')" />
            </div>
        </div>
    </x-panel>

    <x-panel title="Prüfung" icon="shield-check">
        <input type="hidden" name="requires_inspection" value="0">
        <label for="requires_inspection" class="inline-flex min-h-10 cursor-pointer items-center gap-3">
            <input id="requires_inspection" name="requires_inspection" type="checkbox" value="1" x-model="inspection"
                class="h-4 w-4 rounded border-ink-muted text-primary focus:ring-primary"
                @checked(old('requires_inspection', $device->requires_inspection))>
            <span class="text-body text-ink">Prüfpflichtig nach DGUV V3</span>
        </label>
        <x-field-error class="mt-1.5" :messages="$errors->get('requires_inspection')" />

        <div class="mt-4 grid gap-4 border-t border-divider pt-4 sm:grid-cols-2" x-show="inspection" x-cloak>
            <div>
                <x-label for="inspection_interval_months" value="Prüfintervall in Monaten" hint="*" />
                <x-input id="inspection_interval_months" name="inspection_interval_months" type="number" min="1" max="120" class="mt-1.5 tabular-nums"
                    :value="old('inspection_interval_months', $device->inspection_interval_months)"
                    :aria-invalid="$errors->has('inspection_interval_months') ? 'true' : null" />
                <x-field-error class="mt-1.5" :messages="$errors->get('inspection_interval_months')" />
            </div>

            <div>
                <x-label for="next_inspection_due" value="Nächste Prüfung" hint="*" />
                <x-input id="next_inspection_due" name="next_inspection_due" type="date" class="mt-1.5 tabular-nums"
                    :value="old('next_inspection_due', $device->next_inspection_due?->format('Y-m-d'))"
                    :aria-invalid="$errors->has('next_inspection_due') ? 'true' : null" />
                <x-field-error class="mt-1.5" :messages="$errors->get('next_inspection_due')" />
            </div>
        </div>
    </x-panel>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <x-button variant="secondary" :href="$device->exists ? route('devices.show', $device) : route('devices.index')">Abbrechen</x-button>
        <x-button>{{ $device->exists ? 'Änderungen speichern' : 'Gerät anlegen' }}</x-button>
    </div>
</div>
