<?php

namespace App\Http\Requests;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Device::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['requires_inspection' => $this->boolean('requires_inspection')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'inventory_number' => ['required', 'string', 'max:50', Rule::unique('devices', 'inventory_number')->ignore($this->route('device'))],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'requires_inspection' => ['boolean'],
            'inspection_interval_months' => ['required_if:requires_inspection,true', 'nullable', 'integer', 'min:1', 'max:120'],
            'next_inspection_due' => ['required_if:requires_inspection,true', 'nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'inventory_number' => 'Inventarnummer',
            'name' => 'Bezeichnung',
            'category_id' => 'Kategorie',
            'manufacturer' => 'Hersteller',
            'model' => 'Modell',
            'serial_number' => 'Seriennummer',
            'storage_location' => 'Lagerort',
            'requires_inspection' => 'Prüfpflichtig',
            'inspection_interval_months' => 'Prüfintervall',
            'next_inspection_due' => 'Nächste Prüfung',
            'notes' => 'Notizen',
        ];
    }

    /**
     * Validierte Daten ohne Fremdschlüssel (category_id wird separat zugeordnet);
     * Prüffelder werden geleert, wenn nicht prüfpflichtig.
     *
     * @return array<string, mixed>
     */
    public function deviceData(): array
    {
        $data = $this->safe()->except('category_id');

        if (! $data['requires_inspection']) {
            $data['inspection_interval_months'] = null;
            $data['next_inspection_due'] = null;
        }

        return $data;
    }
}
