<?php

namespace App\Http\Requests;

use App\Models\DefectReport;
use Illuminate\Foundation\Http\FormRequest;

class StoreDefectReportRequest extends FormRequest
{
    /**
     * Fehler im eigenen Error-Bag, damit sie nicht mit anderen Formularen kollidieren.
     */
    protected $errorBag = 'defect';

    public function authorize(): bool
    {
        return $this->user()->can('create', DefectReport::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['description' => 'Beschreibung'];
    }
}
