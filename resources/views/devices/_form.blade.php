@csrf

<div class="grid gap-4 sm:grid-cols-2" x-data="{ inspection: @js((bool) old('requires_inspection', $device->requires_inspection)) }">
    <div>
        <x-input-label for="inventory_number" value="Inventarnummer *" />
        <x-text-input id="inventory_number" name="inventory_number" class="mt-1 block w-full" required
            :value="old('inventory_number', $device->inventory_number)" placeholder="ET-0001" />
        <x-input-error class="mt-1" :messages="$errors->get('inventory_number')" />
    </div>

    <div>
        <x-input-label for="category_id" value="Kategorie *" />
        <select id="category_id" name="category_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Bitte wählen</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('category_id', $device->category_id) === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <x-input-error class="mt-1" :messages="$errors->get('category_id')" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="name" value="Bezeichnung *" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" required :value="old('name', $device->name)" />
        <x-input-error class="mt-1" :messages="$errors->get('name')" />
    </div>

    @foreach (['manufacturer' => 'Hersteller', 'model' => 'Modell', 'serial_number' => 'Seriennummer', 'storage_location' => 'Lagerort'] as $field => $label)
        <div>
            <x-input-label :for="$field" :value="$label" />
            <x-text-input :id="$field" :name="$field" class="mt-1 block w-full" :value="old($field, $device->$field)" />
            <x-input-error class="mt-1" :messages="$errors->get($field)" />
        </div>
    @endforeach

    <div class="sm:col-span-2">
        <input type="hidden" name="requires_inspection" value="0">
        <label for="requires_inspection" class="inline-flex items-center gap-2">
            <input id="requires_inspection" name="requires_inspection" type="checkbox" value="1" x-model="inspection"
                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                @checked(old('requires_inspection', $device->requires_inspection))>
            <span class="text-sm text-gray-700">Prüfpflichtig (DGUV V3)</span>
        </label>
        <x-input-error class="mt-1" :messages="$errors->get('requires_inspection')" />
    </div>

    <div x-show="inspection">
        <x-input-label for="inspection_interval_months" value="Prüfintervall (Monate) *" />
        <x-text-input id="inspection_interval_months" name="inspection_interval_months" type="number" min="1" max="120" class="mt-1 block w-full"
            :value="old('inspection_interval_months', $device->inspection_interval_months)" />
        <x-input-error class="mt-1" :messages="$errors->get('inspection_interval_months')" />
    </div>

    <div x-show="inspection">
        <x-input-label for="next_inspection_due" value="Nächste Prüfung *" />
        <x-text-input id="next_inspection_due" name="next_inspection_due" type="date" class="mt-1 block w-full"
            :value="old('next_inspection_due', $device->next_inspection_due?->format('Y-m-d'))" />
        <x-input-error class="mt-1" :messages="$errors->get('next_inspection_due')" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Notizen" />
        <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes', $device->notes) }}</textarea>
        <x-input-error class="mt-1" :messages="$errors->get('notes')" />
    </div>
</div>

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Speichern</x-primary-button>
    <a href="{{ $device->exists ? route('devices.show', $device) : route('devices.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Abbrechen</a>
</div>
