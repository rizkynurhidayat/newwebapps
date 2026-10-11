<?php

namespace App\Http\Requests;

use App\Models\DefectCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreDefectTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('defect_category_id')) {
            $defaultCategory = DefectCategory::firstOrCreate(
                ['code' => 'GEN'],
                [
                    'name' => 'Kategori Standar Mutu',
                    'description' => 'Kategori mutu umum / standar produksi',
                ]
            );

            $this->merge([
                'defect_category_id' => $defaultCategory->id,
            ]);
        }

        if (! $this->filled('default_5m_category')) {
            $this->merge([
                'default_5m_category' => 'machine',
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'defect_category_id' => ['required', 'exists:defect_categories,id'],
            'code' => ['required', 'string', 'max:50', 'unique:defect_types,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'severity' => ['required', 'string', 'in:minor,major,critical'],
            'default_5m_category' => ['required', 'string', 'in:man,machine,method,material,measurement,environment'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
