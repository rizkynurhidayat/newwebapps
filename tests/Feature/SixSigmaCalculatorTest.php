<?php

use App\Models\DefectCategory;
use App\Models\DefectType;
use App\Services\SixSigmaCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->calculator = app(SixSigmaCalculatorService::class);
});

test('calculates accurate dpu, dpo, dpmo, yield, and sigma level', function () {
    // Sample Size = 100, Passed = 95, Defective Units = 5, Total Defects = 5, Opportunities = 5
    $metrics = $this->calculator->calculateMetrics(
        sampleSize: 100,
        passedQty: 95,
        defectsCount: 5,
        opportunitiesPerUnit: 5
    );

    // DPU = 5 / 100 = 0.05
    expect($metrics['dpu'])->toBe(0.05);

    // Total opportunities = 100 * 5 = 500
    // DPO = 5 / 500 = 0.010000
    expect($metrics['dpo'])->toBe(0.01);

    // DPMO = 0.01 * 1,000,000 = 10,000
    expect($metrics['dpmo'])->toBe(10000.0);

    // Yield = (95 / 100) * 100 = 95.0%
    expect($metrics['yield'])->toBe(95.0);

    // Sigma Level for DPMO 10,000 with 1.5 sigma shift is approx 3.83
    expect($metrics['sigma_level'])->toBeGreaterThan(3.70)
        ->toBeLessThan(4.00);
});

test('returns 6.00 sigma level when zero defects occur', function () {
    $metrics = $this->calculator->calculateMetrics(
        sampleSize: 100,
        passedQty: 100,
        defectsCount: 0,
        opportunitiesPerUnit: 5
    );

    expect($metrics['dpmo'])->toBe(0.0);
    expect($metrics['yield'])->toBe(100.0);
    expect($metrics['sigma_level'])->toBe(6.00);
});

test('computes pareto 80/20 distribution with vital few identification', function () {
    $cat = DefectCategory::create(['code' => 'CAT-TEST', 'name' => 'Testing']);
    $typeA = DefectType::create(['defect_category_id' => $cat->id, 'code' => 'DEF-A', 'name' => 'Major Scratch']);
    $typeB = DefectType::create(['defect_category_id' => $cat->id, 'code' => 'DEF-B', 'name' => 'Micro Crack']);
    $typeC = DefectType::create(['defect_category_id' => $cat->id, 'code' => 'DEF-C', 'name' => 'Burrs']);

    $defects = collect([
        (object) ['defect_type_id' => $typeA->id, 'defect_qty' => 70, 'defectType' => $typeA],
        (object) ['defect_type_id' => $typeB->id, 'defect_qty' => 20, 'defectType' => $typeB],
        (object) ['defect_type_id' => $typeC->id, 'defect_qty' => 10, 'defectType' => $typeC],
    ]);

    $pareto = $this->calculator->calculatePareto($defects);

    expect($pareto['total_defects'])->toBe(100);
    expect($pareto['items'][0]['defect_code'])->toBe('DEF-A');
    expect($pareto['items'][0]['percentage'])->toBe(70.0);
    expect($pareto['items'][0]['is_vital_few'])->toBeTrue();
    expect($pareto['items'][1]['defect_code'])->toBe('DEF-B');
});

test('computes spc p-chart control limits properly', function () {
    $inspections = collect([
        (object) ['id' => 1, 'inspection_number' => 'QC-1', 'sample_size_inspected' => 100, 'defective_units_qty' => 4, 'inspection_time' => now()],
        (object) ['id' => 2, 'inspection_number' => 'QC-2', 'sample_size_inspected' => 100, 'defective_units_qty' => 5, 'inspection_time' => now()],
        (object) ['id' => 3, 'inspection_number' => 'QC-3', 'sample_size_inspected' => 100, 'defective_units_qty' => 6, 'inspection_time' => now()],
    ]);

    $spc = $this->calculator->calculateSpcControlChart($inspections);

    // Total inspected = 300, total defects = 15 => p_bar = 0.05
    expect($spc['cl'])->toBe(0.05);
    expect($spc['ucl'])->toBeGreaterThan(0.05);
    expect($spc['lcl'])->toBeLessThan(0.05);
    expect($spc['has_variable_limits'])->toBeFalse();
    expect($spc['points'])->toHaveCount(3);
});

test('computes variable sample size spc p-chart limits per week with 6-decimal precision', function () {
    $weeklySamples = [
        [2430, 15],
        [3319, 17],
        [4550, 17],
        [3400, 20],
        [3400, 13],
        [3600, 15],
        [3800, 15],
        [4500, 17],
        [5200, 14],
        [5400, 18],
        [6000, 27],
        [6000, 29],
    ];

    $inspections = collect($weeklySamples)->map(function (array $row, int $idx) {
        return (object) [
            'id' => $idx + 1,
            'inspection_number' => 'QC-202611-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
            'sample_size_inspected' => $row[0],
            'defective_units_qty' => $row[1],
            'inspection_time' => now()->addWeeks($idx),
        ];
    });

    $spc = $this->calculator->calculateSpcControlChart($inspections);

    expect($spc['cl'])->toBe(0.004206);
    expect($spc['has_variable_limits'])->toBeTrue();
    expect($spc['points'])->toHaveCount(12);

    // Week 1: n=2430, d=15 => p=0.006173, CL=0.004206, UCL=0.008144, LCL=0.000267
    expect($spc['points'][0]['p'])->toBe(0.006173);
    expect($spc['points'][0]['cl'])->toBe(0.004206);
    expect($spc['points'][0]['ucl'])->toBe(0.008144);
    expect($spc['points'][0]['lcl'])->toBe(0.000267);
    expect($spc['points'][0]['out_of_control'])->toBeFalse();

    // Week 12: n=6000, d=29 => p=0.004833, UCL=0.006712, LCL=0.001699
    expect($spc['points'][11]['p'])->toBe(0.004833);
    expect($spc['points'][11]['ucl'])->toBe(0.006712);
    expect($spc['points'][11]['lcl'])->toBe(0.001699);
    expect($spc['ucl_min'])->toBe(0.006712);
    expect($spc['ucl_max'])->toBe(0.008144);
    expect($spc['lcl_min'])->toBe(0.000267);
    expect($spc['lcl_max'])->toBe(0.001699);
});

test('detects out of control points against each point variable ucl and lcl', function () {
    $inspections = collect([
        (object) ['id' => 1, 'inspection_number' => 'QC-1', 'period_label' => 'Apr 2026 (M1)', 'sample_size_inspected' => 100, 'defective_units_qty' => 2, 'inspection_time' => now()],
        (object) ['id' => 2, 'inspection_number' => 'QC-2', 'period_label' => 'Apr 2026 (M2)', 'sample_size_inspected' => 1000, 'defective_units_qty' => 60, 'inspection_time' => now()->addWeek()],
        (object) ['id' => 3, 'inspection_number' => 'QC-3', 'period_label' => 'Apr 2026 (M3)', 'sample_size_inspected' => 1000, 'defective_units_qty' => 0, 'inspection_time' => now()->addWeeks(2)],
    ]);

    $spc = $this->calculator->calculateSpcControlChart($inspections);

    expect($spc['points'][0]['period_label'])->toBe('Apr 2026 (M1)');
    expect($spc['points'][0]['out_of_control'])->toBeFalse();
    expect($spc['points'][1]['out_of_control'])->toBeTrue();
    expect($spc['points'][2]['out_of_control'])->toBeTrue();
});

test('calculates accurate sigma level for 3119 samples and 14 defects benchmark', function () {
    // Benchmark: N = 3119, Passed = 3105, Defects = 14, Opportunities = 5
    // DPO = 14 / (3119 * 5) = 0.0008977236...
    // NORMSINV(1 - DPO) = 3.1221...
    // Sigma Level = 3.1221 + 1.5 = 4.6221 => rounded to 4.62
    $metrics = $this->calculator->calculateMetrics(
        sampleSize: 3119,
        passedQty: 3105,
        defectsCount: 14,
        opportunitiesPerUnit: 5
    );

    expect($metrics['dpu'])->toBe(0.0045);
    expect($metrics['dpo'])->toBe(0.000898);
    expect($metrics['dpmo'])->toBe(898.0);
    expect($metrics['yield'])->toBe(99.55);
    expect($metrics['sigma_level'])->toBe(4.62);

    // Verify raw inverse normal CDF accuracy
    $exactDpo = 14 / (3119 * 5);
    $z = $this->calculator->inverseNormalCdf(1.0 - $exactDpo);
    expect(round($z, 4))->toBe(3.1221);
    expect(round($z + 1.5, 4))->toBe(4.6221);
});

test('inverseNormalCdf handles lower tail, central, upper tail, and mathematical symmetry', function () {
    // Central region
    expect($this->calculator->inverseNormalCdf(0.5))->toBe(0.0);
    expect(round($this->calculator->inverseNormalCdf(0.8413447), 4))->toBe(1.0);

    // Lower tail (p < 0.02425) - must not fail operator precedence
    $zLow = $this->calculator->inverseNormalCdf(0.001);
    expect(round($zLow, 4))->toBe(-3.0902);

    // Upper tail (p > 0.97575)
    $zHigh = $this->calculator->inverseNormalCdf(0.999);
    expect(round($zHigh, 4))->toBe(3.0902);

    // Symmetry test: NormSInv(p) + NormSInv(1 - p) == 0
    expect(round($zLow + $zHigh, 6))->toBe(0.0);

    // Extreme boundaries
    expect($this->calculator->inverseNormalCdf(0.0))->toBe(-6.0);
    expect($this->calculator->inverseNormalCdf(1.0))->toBe(6.0);
});
