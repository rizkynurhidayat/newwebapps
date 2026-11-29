<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\InspectionResult;
use App\Models\CapaAction;
use App\Models\ProductionBatch;
use App\Models\QualityInspection;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public function __construct(
        public SixSigmaCalculatorService $sixSigmaCalculator
    ) {}

    /**
     * Generate next sequential Batch Number (format: LOT-YYYYMM-XXXX).
     */
    public function generateBatchNumber(): string
    {
        $prefix = 'LOT-'.now()->format('Ym').'-';
        $latest = ProductionBatch::where('batch_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('batch_number');

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate next sequential Inspection Number (format: QC-YYYYMM-XXXX).
     */
    public function generateInspectionNumber(): string
    {
        $prefix = 'QC-'.now()->format('Ym').'-';
        $latest = QualityInspection::withTrashed()
            ->where('inspection_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('inspection_number');

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate next sequential CAPA Number (format: CAPA-YYYYMM-XXXX).
     */
    public function generateCapaNumber(): string
    {
        $prefix = 'CAPA-'.now()->format('Ym').'-';
        $latest = CapaAction::where('capa_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('capa_number');

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Atomically record a Quality Inspection with its defect items and calculate Six Sigma metrics.
     *
     * @param  array{
     *     production_batch_id: int,
     *     inspector_id: int,
     *     inspection_time: string|Carbon,
     *     inspection_year?: int|null,
     *     inspection_month?: int|null,
     *     inspection_week?: int|null,
     *     inspection_stage: string,
     *     sample_size_inspected: int,
     *     defective_units_qty: int,
     *     notes?: string|null,
     *     complete_batch?: bool|int|string|null,
     *     defects?: array<int, array{defect_type_id: int, defect_qty: int, root_cause_category: string, root_cause_notes?: string|null, photo_path?: string|null}>
     * }  $data
     */
    public function recordInspection(array $data): QualityInspection
    {
        return DB::transaction(function () use ($data) {
            $batch = ProductionBatch::with('product')->findOrFail($data['production_batch_id']);
            $attributes = $this->buildInspectionAttributes($batch, $data);

            $inspection = QualityInspection::create(array_merge([
                'inspection_number' => $this->generateInspectionNumber(),
                'inspector_id' => $data['inspector_id'],
            ], $attributes));

            $this->syncInspectionDefects($inspection, $data['defects'] ?? []);
            $this->updateBatchIfCompleted($batch, $data, $attributes['passed_qty']);

            return $inspection->load(['inspectionDefects.defectType', 'productionBatch.product']);
        });
    }

    /**
     * Atomically update an existing Quality Inspection, replace its defect items, and recalculate Six Sigma metrics.
     *
     * @param  array{
     *     production_batch_id?: int|null,
     *     inspection_time?: string|Carbon|null,
     *     inspection_year?: int|null,
     *     inspection_month?: int|null,
     *     inspection_week?: int|null,
     *     inspection_stage?: string|null,
     *     sample_size_inspected: int,
     *     defective_units_qty: int,
     *     notes?: string|null,
     *     complete_batch?: bool|int|string|null,
     *     defects?: array<int, array{defect_type_id: int, defect_qty: int, root_cause_category: string, root_cause_notes?: string|null, photo_path?: string|null}>
     * }  $data
     */
    public function updateInspection(QualityInspection $inspection, array $data): QualityInspection
    {
        return DB::transaction(function () use ($inspection, $data) {
            $batchId = $data['production_batch_id'] ?? $inspection->production_batch_id;
            $batch = ProductionBatch::with('product')->findOrFail($batchId);

            if (empty($data['inspection_stage'])) {
                $data['inspection_stage'] = $inspection->inspection_stage?->value ?? 'in_process';
            }

            $attributes = $this->buildInspectionAttributes($batch, $data);

            $inspection->update($attributes);
            $inspection->inspectionDefects()->delete();
            $this->syncInspectionDefects($inspection, $data['defects'] ?? []);
            $this->updateBatchIfCompleted($batch, $data, $attributes['passed_qty']);

            return $inspection->fresh(['inspectionDefects.defectType', 'productionBatch.product']);
        });
    }

    /**
     * Soft-delete a single Quality Inspection.
     */
    public function deleteInspection(QualityInspection $inspection): bool
    {
        return (bool) DB::transaction(fn () => $inspection->delete());
    }

    /**
     * Soft-delete multiple selected Quality Inspections.
     *
     * @param  array<int, int>  $ids
     */
    public function bulkDeleteInspections(array $ids): int
    {
        return (int) DB::transaction(fn () => QualityInspection::whereIn('id', $ids)->delete());
    }

    /**
     * Soft-delete all active Quality Inspections.
     */
    public function deleteAllInspections(): int
    {
        return (int) DB::transaction(fn () => QualityInspection::query()->delete());
    }

    /**
     * Compute Six Sigma attributes and normalized period fields for a Quality Inspection.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildInspectionAttributes(ProductionBatch $batch, array $data): array
    {
        $product = $batch->product;
        $sampleSize = (int) $data['sample_size_inspected'];
        $defectiveUnits = (int) ($data['defective_units_qty'] ?? 0);
        $passedQty = max(0, $sampleSize - $defectiveUnits);

        $defectsList = $data['defects'] ?? [];
        $totalDefectsCount = 0;
        foreach ($defectsList as $defect) {
            $totalDefectsCount += (int) ($defect['defect_qty'] ?? 0);
        }

        if ($totalDefectsCount === 0 && $defectiveUnits > 0) {
            $totalDefectsCount = $defectiveUnits;
        }

        $opportunities = $product->defect_opportunities_per_unit ?? 5;
        $metrics = $this->sixSigmaCalculator->calculateMetrics(
            $sampleSize,
            $passedQty,
            $totalDefectsCount,
            $opportunities
        );

        $defectRate = $sampleSize > 0 ? ($defectiveUnits / $sampleSize) : 0;
        $resultStatus = match (true) {
            $defectiveUnits === 0 => InspectionResult::Passed,
            $defectRate <= 0.05 => InspectionResult::Conditional,
            default => InspectionResult::Rejected,
        };

        $inspectionTime = isset($data['inspection_time']) ? Carbon::parse($data['inspection_time']) : now();
        $inspectionYear = isset($data['inspection_year']) ? (int) $data['inspection_year'] : $inspectionTime->year;
        $inspectionMonth = isset($data['inspection_month']) ? (int) $data['inspection_month'] : $inspectionTime->month;
        $inspectionWeek = isset($data['inspection_week']) ? (int) $data['inspection_week'] : min(4, (int) ceil($inspectionTime->day / 7));

        return [
            'production_batch_id' => $batch->id,
            'inspection_time' => $inspectionTime,
            'inspection_year' => $inspectionYear,
            'inspection_month' => $inspectionMonth,
            'inspection_week' => $inspectionWeek,
            'inspection_stage' => $data['inspection_stage'] ?? 'in_process',
            'sample_size_inspected' => $sampleSize,
            'passed_qty' => $passedQty,
            'defective_units_qty' => $defectiveUnits,
            'total_defects_count' => $totalDefectsCount,
            'dpu' => $metrics['dpu'],
            'dpo' => $metrics['dpo'],
            'dpmo' => $metrics['dpmo'],
            'sigma_level' => $metrics['sigma_level'],
            'yield_percentage' => $metrics['yield'],
            'result_status' => $resultStatus,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * Persist line-item defect entries for a Quality Inspection.
     *
     * @param  array<int, array<string, mixed>>  $defectsList
     */
    private function syncInspectionDefects(QualityInspection $inspection, array $defectsList): void
    {
        foreach ($defectsList as $defect) {
            if (! empty($defect['defect_type_id']) && ! empty($defect['defect_qty'])) {
                $inspection->inspectionDefects()->create([
                    'defect_type_id' => $defect['defect_type_id'],
                    'defect_qty' => (int) $defect['defect_qty'],
                    'root_cause_category' => $defect['root_cause_category'] ?? 'machine',
                    'root_cause_notes' => $defect['root_cause_notes'] ?? null,
                    'photo_path' => $defect['photo_path'] ?? null,
                ]);
            }
        }
    }

    /**
     * Mark production batch completed if requested by inspection submission.
     *
     * @param  array<string, mixed>  $data
     */
    private function updateBatchIfCompleted(ProductionBatch $batch, array $data, int $passedQty): void
    {
        if (! empty($data['complete_batch'])) {
            $batch->update([
                'actual_qty' => $passedQty,
                'status' => BatchStatus::Completed,
            ]);
        }
    }
}
