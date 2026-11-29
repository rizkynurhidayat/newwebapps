<?php

namespace App\Http\Requests;

use App\Models\QualityInspection;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQualityInspectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isQc());
    }

    protected function prepareForValidation(): void
    {
        /** @var QualityInspection|null $inspection */
        $inspection = $this->route('inspection');

        if ($this->filled('inspection_month') && $this->filled('inspection_week')) {
            $yearRaw = $this->input('inspection_year');
            $year = is_numeric($yearRaw) ? (int) $yearRaw : ($inspection?->inspection_year ?? now()->year);
            $month = is_numeric($this->input('inspection_month')) ? (int) $this->input('inspection_month') : 0;
            $week = is_numeric($this->input('inspection_week')) ? (int) $this->input('inspection_week') : 0;

            if ($year >= 2020 && $year <= 2099 && $month >= 1 && $month <= 12 && $week >= 1 && $week <= 4) {
                $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
                $day = min($daysInMonth, ($week - 1) * 7 + 1);

                $this->merge([
                    'inspection_year' => $year,
                    'inspection_time' => Carbon::create($year, $month, $day, 9, 0, 0)->toDateTimeString(),
                ]);
            }
        } elseif ($this->filled('inspection_time')) {
            $dt = Carbon::parse($this->input('inspection_time'));
            $this->merge([
                'inspection_year' => $this->input('inspection_year') ?: $dt->year,
                'inspection_month' => $this->input('inspection_month') ?: $dt->month,
                'inspection_week' => $this->input('inspection_week') ?: min(4, (int) ceil($dt->day / 7)),
            ]);
        }

        $this->merge([
            'production_batch_id' => $this->input('production_batch_id') ?: $inspection?->production_batch_id,
            'inspection_stage' => $this->input('inspection_stage') ?: ($inspection?->inspection_stage?->value ?? 'in_process'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'production_batch_id' => ['required', 'exists:production_batches,id'],
            'inspection_year' => ['nullable', 'integer', 'between:2020,2099'],
            'inspection_month' => ['required_without:inspection_time', 'nullable', 'integer', 'between:1,12'],
            'inspection_week' => ['required_without:inspection_time', 'nullable', 'integer', 'between:1,4'],
            'inspection_time' => ['required', 'date'],
            'inspection_stage' => ['required', 'string', 'in:incoming,in_process,final_qa'],
            'sample_size_inspected' => ['required', 'integer', 'min:1'],
            'defective_units_qty' => ['required', 'integer', 'min:0', 'lte:sample_size_inspected'],
            'notes' => ['nullable', 'string'],
            'complete_batch' => ['nullable', 'boolean'],
            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['required_with:defects', 'exists:defect_types,id'],
            'defects.*.defect_qty' => ['required_with:defects', 'integer', 'min:1'],
            'defects.*.root_cause_category' => ['required_with:defects', 'string', 'in:man,machine,method,material,measurement,environment'],
            'defects.*.root_cause_notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'inspection_year' => 'tahun pemeriksaan',
            'inspection_month' => 'bulan pemeriksaan',
            'inspection_week' => 'minggu pemeriksaan',
            'sample_size_inspected' => 'ukuran sampel diperiksa',
            'defective_units_qty' => 'jumlah unit cacat',
        ];
    }
}
