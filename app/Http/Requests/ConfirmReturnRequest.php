<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('confirmReturn', $this->route('loan'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['defective' => $this->boolean('defective')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'return_notes' => ['required_if:defective,true', 'nullable', 'string', 'max:2000'],
            'defective' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'return_notes' => 'Notiz',
            'defective' => 'Defekt',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'return_notes.required_if' => 'Bitte den Defekt in der Notiz beschreiben.',
        ];
    }
}
