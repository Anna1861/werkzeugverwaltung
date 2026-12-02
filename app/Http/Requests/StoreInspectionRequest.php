<?php

namespace App\Http\Requests;

use App\Enums\InspectionResult;
use App\Models\Inspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInspectionRequest extends FormRequest
{
    protected $errorBag = 'inspection';

    public function authorize(): bool
    {
        return $this->user()->can('create', Inspection::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'inspected_at' => ['required', 'date', 'before_or_equal:today'],
            'result' => ['required', Rule::enum(InspectionResult::class)],
            'notes' => ['required_if:result,'.InspectionResult::NichtBestanden->value, 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'inspected_at' => 'Prüfdatum',
            'result' => 'Ergebnis',
            'notes' => 'Bemerkung',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspected_at.before_or_equal' => 'Das Prüfdatum darf nicht in der Zukunft liegen.',
            'notes.required_if' => 'Bitte den Mangel beschreiben, wenn die Prüfung nicht bestanden ist.',
        ];
    }
}
