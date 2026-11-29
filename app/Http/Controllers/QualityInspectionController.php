<?php

namespace App\Http\Controllers;

use App\Enums\InspectionStage;
use App\Http\Requests\BulkDestroyQualityInspectionRequest;
use App\Http\Requests\StoreQualityInspectionRequest;
use App\Http\Requests\UpdateQualityInspectionRequest;
use App\Models\DefectType;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\QualityInspection;
use App\Services\ProductionService;
use App\Services\SixSigmaCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QualityInspectionController extends Controller
{
    public function __construct(
        public ProductionService $productionService,
        public SixSigmaCalculatorService $sixSigmaCalculator
    ) {}

    public function index(Request $request): View
    {
        $query = QualityInspection::query()
            ->with(['productionBatch.product', 'productionBatch.productionLine', 'inspector'])
            ->withCount('inspectionDefects');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('inspection_number', 'like', "%{$search}%")
                    ->orWhereHas('productionBatch', fn ($b) => $b->where('batch_number', 'like', "%{$search}%"))
                    ->orWhereHas('productionBatch.product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('stage')) {
            $query->where('inspection_stage', $request->stage);
        }

        if ($request->filled('result')) {
            $query->where('result_status', $request->result);
        }

        $printableInspections = (clone $query)->latest('inspection_time')->latest('id')->get();
        $inspections = $query->latest('inspection_time')->latest('id')->paginate(10)->withQueryString();
        $totalInspectionsCount = QualityInspection::count();

        $printSummary = [
            'count' => $printableInspections->count(),
            'total_sample' => $printableInspections->sum('sample_size_inspected'),
            'total_defective' => $printableInspections->sum('defective_units_qty'),
            'avg_yield' => $printableInspections->isNotEmpty() ? round((float) $printableInspections->avg('yield_percentage'), 2) : 0.0,
            'avg_sigma' => $printableInspections->isNotEmpty() ? round((float) $printableInspections->avg('sigma_level'), 2) : 0.0,
        ];

        return view('admin.inspections.index', compact('inspections', 'totalInspectionsCount', 'printableInspections', 'printSummary'));
    }

    public function create(Request $request): View
    {
        $singleProduct = Product::first();

        // Cari batch aktif atau batch pertama dari produk tunggal pabrik
        $defaultBatch = ProductionBatch::with(['product', 'productionLine'])
            ->where('product_id', $singleProduct?->id)
            ->whereIn('status', ['in_production', 'draft'])
            ->latest('production_date')
            ->first();

        if (! $defaultBatch) {
            $defaultBatch = ProductionBatch::with(['product', 'productionLine'])->latest('id')->first();
        }

        if (! $defaultBatch && $singleProduct) {
            $defaultBatch = ProductionBatch::create([
                'batch_number' => 'LOT-'.now()->format('Ym').'-0001',
                'product_id' => $singleProduct->id,
                'production_date' => now()->toDateString(),
                'shift' => 'Shift 1',
                'target_qty' => 1000,
                'actual_qty' => 1000,
                'status' => 'in_production',
            ]);
            $defaultBatch->load('product');
        }

        $batches = ProductionBatch::with(['product', 'productionLine'])
            ->whereIn('status', ['in_production', 'draft'])
            ->latest('production_date')
            ->get();

        $selectedBatch = $defaultBatch;
        if ($request->filled('batch_id')) {
            $selectedBatch = ProductionBatch::with('product')->find($request->batch_id) ?: $defaultBatch;
        }

        $defectTypes = DefectType::active()->with('defectCategory')->orderBy('code')->get();
        $stages = InspectionStage::cases();
        $nextInspectionNumber = $this->productionService->generateInspectionNumber();

        return view('admin.inspections.create', compact(
            'singleProduct',
            'defaultBatch',
            'batches',
            'selectedBatch',
            'defectTypes',
            'stages',
            'nextInspectionNumber'
        ));
    }

    public function store(StoreQualityInspectionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['inspector_id'] = auth()->id();

        $inspection = $this->productionService->recordInspection($data);

        return redirect()->route('admin.inspections.show', $inspection)
            ->with('success', "Pemeriksaan {$inspection->inspection_number} berhasil dicatat. Tingkat Kualitas: {$inspection->sigma_level} Sigma.");
    }

    public function show(QualityInspection $inspection): View
    {
        $inspection->load([
            'productionBatch.product',
            'productionBatch.productionLine',
            'productionBatch.supervisor',
            'inspector',
            'inspectionDefects.defectType.defectCategory',
        ]);

        return view('admin.inspections.show', compact('inspection'));
    }

    public function edit(QualityInspection $inspection): View
    {
        $inspection->load([
            'productionBatch.product',
            'productionBatch.productionLine',
            'inspectionDefects.defectType',
        ]);

        $usedDefectTypeIds = $inspection->inspectionDefects->pluck('defect_type_id')->filter()->all();
        $defectTypes = DefectType::query()
            ->where(function ($query) use ($usedDefectTypeIds) {
                $query->where('is_active', true);
                if (! empty($usedDefectTypeIds)) {
                    $query->orWhereIn('id', $usedDefectTypeIds);
                }
            })
            ->with('defectCategory')
            ->orderBy('code')
            ->get();

        $singleProduct = $inspection->productionBatch?->product ?? Product::first();
        $defaultBatch = $inspection->productionBatch;
        $selectedBatch = $inspection->productionBatch;
        $stages = InspectionStage::cases();

        return view('admin.inspections.edit', compact(
            'inspection',
            'singleProduct',
            'defaultBatch',
            'selectedBatch',
            'defectTypes',
            'stages'
        ));
    }

    public function update(UpdateQualityInspectionRequest $request, QualityInspection $inspection): RedirectResponse
    {
        $updated = $this->productionService->updateInspection($inspection, $request->validated());

        return redirect()->route('admin.inspections.show', $updated)
            ->with('success', "Pemeriksaan {$updated->inspection_number} berhasil diperbarui. Tingkat Kualitas: {$updated->sigma_level} Sigma.");
    }

    public function destroy(QualityInspection $inspection): RedirectResponse
    {
        $inspectionNumber = $inspection->inspection_number;
        $this->productionService->deleteInspection($inspection);

        return redirect()->route('admin.inspections.index')
            ->with('success', "Data pemeriksaan {$inspectionNumber} berhasil dihapus.");
    }

    public function bulkDestroy(BulkDestroyQualityInspectionRequest $request): RedirectResponse
    {
        $deletedCount = $this->productionService->bulkDeleteInspections($request->validated('ids'));

        return redirect()->route('admin.inspections.index')
            ->with('success', "{$deletedCount} data pemeriksaan QC terpilih berhasil dihapus.");
    }

    public function destroyAll(): RedirectResponse
    {
        $deletedCount = $this->productionService->deleteAllInspections();

        if ($deletedCount === 0) {
            return redirect()->route('admin.inspections.index')
                ->with('error', 'Tidak ada data pemeriksaan QC untuk dihapus.');
        }

        return redirect()->route('admin.inspections.index')
            ->with('success', "Seluruh data pemeriksaan QC ({$deletedCount} data) berhasil dihapus.");
    }

    /**
     * Real-time calculation endpoint for the inspection form.
     */
    public function calculatePreview(Request $request): JsonResponse
    {
        $sampleSize = (int) $request->input('sample_size', 100);
        $defectiveUnits = (int) $request->input('defective_units', 0);
        $passedQty = max(0, $sampleSize - $defectiveUnits);
        $totalDefects = (int) $request->input('total_defects', $defectiveUnits);
        $opportunities = (int) $request->input('opportunities_per_unit', 5);

        $metrics = $this->sixSigmaCalculator->calculateMetrics(
            $sampleSize,
            $passedQty,
            $totalDefects,
            $opportunities
        );

        return response()->json($metrics);
    }
}
