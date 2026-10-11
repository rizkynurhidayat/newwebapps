<?php

namespace App\Http\Requests;

use App\Models\DefectCategory;
use App\Models\DefectType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDefectTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('defect_category_id')) {
            $defect = $this->route('defect') ?? $this->route('defect_type');
            $existingId = $defect instanceof DefectType ? $defect->defect_category_id : null;

            if ($existingId) {
                $this->merge(['defect_category_id' => $existingId]);
            } else {
                $defaultCategory = DefectCategory::firstOrCreate(
                    ['code' => 'GEN'],
                    [
                        'name' => 'Kategori Standar Mutu',
                        'description' => 'Kategori mutu umum / standar produksi',
                    ]
                );

                $this->merge(['defect_category_id' => $defaultCategory->id]);
            }
        }

        if (! $this->filled('default_5m_category')) {
            $defect = $this->route('defect') ?? $this->route('defect_type');
            $existing5m = $defect instanceof DefectType ? $defect->default_5m_category?->value : null;

            $this->merge([
                'default_5m_category' => $existing5m ?? 'machine',
            ]);
        }
    }

    public function rules(): array
    {
        $defect = $this->route('defect') ?? $this->route('defect_type');
        $defectTypeId = $defect instanceof DefectType ? $defect->id : ($defect?->id ?? $defect);

        return [
            'defect_category_id' => ['required', 'exists:defect_categories,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('defect_types', 'code')->ignore($defectTypeId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'severity' => ['required', 'string', 'in:minor,major,critical'],
            'default_5m_category' => ['required', 'string', 'in:man,machine,method,material,measurement,environment'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
