<?php

use App\Enums\BatchStatus;
use App\Enums\CapaStatus;
use App\Enums\DefectSeverity;
use App\Enums\InspectionStage;
use App\Enums\IshikawaCategory;
use App\Enums\ProductionShift;
use App\Enums\UserRole;
use App\Models\CapaAction;
use App\Models\DefectCategory;
use App\Models\DefectType;
use App\Models\MachineRiskAssessment;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionLine;
use App\Models\User;
use App\Services\ProductionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Plant Manager Print',
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);

    $this->qc = User::factory()->create([
        'name' => 'QC Inspector Print',
        'role' => UserRole::Qc,
        'is_active' => true,
    ]);

    $this->product = Product::create([
        'part_number' => 'BSL-7110-RH',
        'name' => 'Bracket Seat Leg Front RH',
        'raw_material' => 'Plat Baja SPCC 2.0 mm',
        'unit' => 'pcs',
        'defect_opportunities_per_unit' => 5,
        'standard_cycle_time' => 18.0,
        'is_active' => true,
    ]);

    $this->line = ProductionLine::create([
        'line_code' => 'LINE-STAMP-01',
        'name' => 'Mesin Stamping Press 250 Ton',
        'status' => 'operational',
    ]);

    $this->batch = ProductionBatch::create([
        'batch_number' => 'LOT-202611-0001',
        'product_id' => $this->product->id,
        'production_line_id' => $this->line->id,
        'supervisor_id' => $this->admin->id,
        'production_date' => now()->toDateString(),
        'shift' => ProductionShift::Shift1,
        'target_qty' => 500,
        'actual_qty' => 0,
        'status' => BatchStatus::InProduction,
    ]);

    $this->category = DefectCategory::create([
        'code' => 'CAT-STAMP',
        'name' => 'Stamping Defects',
    ]);

    $this->defectType = DefectType::create([
        'defect_category_id' => $this->category->id,
        'code' => 'DEF-EXC',
        'name' => 'excrap',
        'severity' => DefectSeverity::Major,
        'default_5m_category' => IshikawaCategory::Machine,
        'is_active' => true,
    ]);
});

test('admin layout hides sidebar, topbar, backdrop, and flash messages on print and allows multi-page overflow', function () {
    $inspection = app(ProductionService::class)->recordInspection([
        'production_batch_id' => $this->batch->id,
        'inspector_id' => $this->qc->id,
        'inspection_time' => '2026-11-08 09:00:00',
        'inspection_year' => 2026,
        'inspection_month' => 11,
        'inspection_week' => 2,
        'inspection_stage' => InspectionStage::InProcess->value,
        'sample_size_inspected' => 100,
        'defective_units_qty' => 0,
    ]);

    $response = $this->actingAs($this->admin)
        ->withSession(['success' => 'Pesan notifikasi layar'])
        ->get(route('admin.inspections.show', $inspection));

    $response->assertOk()
        ->assertSee('print:hidden', false)
        ->assertSee('print:overflow-visible print:bg-white print:p-0', false)
        ->assertSee('lg:static lg:translate-x-0 print:hidden', false)
        ->assertSee('shadow-sm print:hidden', false);
});

test('qc inspection certificate renders official company letterhead, notes, and print-safe scorecard without signature block', function () {
    $inspection = app(ProductionService::class)->recordInspection([
        'production_batch_id' => $this->batch->id,
        'inspector_id' => $this->qc->id,
        'inspection_time' => '2026-11-08 09:00:00',
        'inspection_year' => 2026,
        'inspection_month' => 11,
        'inspection_week' => 2,
        'inspection_stage' => InspectionStage::InProcess->value,
        'sample_size_inspected' => 100,
        'defective_units_qty' => 2,
        'notes' => 'Catatan verifikasi kalibrasi dies stamping sebelum cetak.',
        'defects' => [
            [
                'defect_type_id' => $this->defectType->id,
                'defect_qty' => 2,
                'root_cause_category' => IshikawaCategory::Machine->value,
                'root_cause_notes' => 'Slug mark ringan',
            ],
        ],
    ]);

    $response = $this->actingAs($this->qc)->get(route('admin.inspections.show', $inspection));

    $response->assertOk()
        ->assertSee('SERTIFIKAT HASIL INSPEKSI KUALITAS (QC)')
        ->assertSee('PT. Trimitra Marganda Unggul')
        ->assertSee('logo TMU.png')
        ->assertSee($inspection->inspection_number)
        ->assertSee('Catatan verifikasi kalibrasi dies stamping sebelum cetak.')
        ->assertSee('Cetak Sertifikat QC')
        ->assertSee('print:bg-white print:text-slate-900', false)
        ->assertDontSee('Mengetahui / Disetujui')
        ->assertDontSee('Tanda Tangan');
});

test('qc inspections index print recap includes all filtered records beyond pagination and preserves rbac', function () {
    $service = app(ProductionService::class);
    $createdInspections = [];

    for ($i = 1; $i <= 12; $i++) {
        $createdInspections[] = $service->recordInspection([
            'production_batch_id' => $this->batch->id,
            'inspector_id' => $this->qc->id,
            'inspection_time' => now()->subDays(12 - $i)->toDateTimeString(),
            'inspection_year' => 2026,
            'inspection_month' => 11,
            'inspection_week' => min(4, (int) ceil($i / 3)),
            'inspection_stage' => InspectionStage::InProcess->value,
            'sample_size_inspected' => 100,
            'defective_units_qty' => $i === 1 ? 0 : 2,
        ]);
    }

    $adminResponse = $this->actingAs($this->admin)->get(route('admin.inspections.index'));
    $adminResponse->assertOk()
        ->assertSee('REKAP DATA HASIL INSPEKSI KUALITAS (QC)')
        ->assertSee('PT. Trimitra Marganda Unggul')
        ->assertSee('Cetak Rekap QC')
        ->assertSee('Total Data Dicetak:')
        ->assertSee('12 inspeksi')
        ->assertSee($createdInspections[0]->inspection_number)
        ->assertSee($createdInspections[11]->inspection_number);

    // Filtered print recap only prints matching status
    $filteredResponse = $this->actingAs($this->admin)->get(route('admin.inspections.index', ['result' => 'passed']));
    $filteredResponse->assertOk()
        ->assertSee('1 inspeksi')
        ->assertSee($createdInspections[0]->inspection_number)
        ->assertDontSee($createdInspections[1]->inspection_number);

    // QC Inspector gets print button, but still never sees delete controls
    $qcResponse = $this->actingAs($this->qc)->get(route('admin.inspections.index'));
    $qcResponse->assertOk()
        ->assertSee('Cetak Rekap QC')
        ->assertDontSee('Hapus Semua')
        ->assertDontSee('Hapus Terpilih');
});

test('analytics report renders official letterhead, active filter metadata, and chart print image containers', function () {
    app(ProductionService::class)->recordInspection([
        'production_batch_id' => $this->batch->id,
        'inspector_id' => $this->qc->id,
        'inspection_time' => '2026-10-10 09:00:00',
        'inspection_year' => 2026,
        'inspection_month' => 10,
        'inspection_week' => 2,
        'inspection_stage' => InspectionStage::InProcess->value,
        'sample_size_inspected' => 100,
        'defective_units_qty' => 3,
        'defects' => [
            [
                'defect_type_id' => $this->defectType->id,
                'defect_qty' => 3,
                'root_cause_category' => IshikawaCategory::Machine->value,
                'root_cause_notes' => 'Slug tertindih',
            ],
        ],
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.analytics.index', [
        'product_id' => $this->product->id,
        'line_id' => $this->line->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-31',
    ]));

    $response->assertOk()
        ->assertSee('LAPORAN ANALITIK MUTU & SIX SIGMA (DMAIC)')
        ->assertSee('PT. Trimitra Marganda Unggul')
        ->assertSee('logo TMU.png')
        ->assertSee('2026-10-01 s/d 2026-10-31')
        ->assertSee('analyticsParetoPrintImg', false)
        ->assertSee('analyticsSpcPrintImg', false)
        ->assertSee('print:bg-slate-50 print:text-slate-900', false);
});

test('risk assessment report renders official letterhead and all filtered hazards without pagination cut-off', function () {
    $hazards = [];
    for ($i = 1; $i <= 12; $i++) {
        $hazards[] = MachineRiskAssessment::create([
            'hazard_code' => 'BHY-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'hazard_name' => "Bahaya Mesin Stamping #{$i}",
            'machine_area' => 'Area Press 250T',
            'risk_description' => "Dampak risiko #{$i}",
            'likelihood' => ($i % 5) + 1,
            'severity' => (($i + 1) % 5) + 1,
            'control_measures' => 'Safety guard dan APD wajib',
            'pic' => 'HSE Officer',
            'status' => 'active',
        ]);
    }

    $response = $this->actingAs($this->admin)->get(route('admin.risks.index'));

    $response->assertOk()
        ->assertSee('LAPORAN ANALISA RESIKO KERJA MESIN STAMPING PRESS (K3)')
        ->assertSee('PT. Trimitra Marganda Unggul')
        ->assertSee('logo TMU.png')
        ->assertSee('Total: 12 Item')
        ->assertSee('BHY-001')
        ->assertSee('BHY-012');
});

test('capa show page renders print button and official letterhead without signature block', function () {
    $capa = CapaAction::create([
        'capa_number' => 'CAPA-202611-0001',
        'defect_type_id' => $this->defectType->id,
        'assigned_to_user_id' => $this->admin->id,
        'title' => 'Perbaikan Vacuum Ejector Mesin 250T',
        'problem_statement' => 'Tingginya cacat excrap akibat vacuum tersumbat.',
        'root_cause_analysis' => '5-Why: Filter udara kotor karena belum ada jadwal TPM.',
        'corrective_action' => 'Bersihkan saluran dan ganti filter.',
        'preventive_action' => 'Checklist TPM harian setiap akhir shift.',
        'target_completion_date' => now()->addDays(5),
        'status' => CapaStatus::InProgress,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.capa.show', $capa));

    $response->assertOk()
        ->assertSee('Cetak Laporan CAPA')
        ->assertSee('LAPORAN TINDAKAN KOREKTIF & PREVENTIF (CAPA)')
        ->assertSee('PT. Trimitra Marganda Unggul')
        ->assertSee('logo TMU.png')
        ->assertSee('CAPA-202611-0001')
        ->assertDontSee('Tanda Tangan');
});

test('dashboard and analytics p-chart render P label, stepped limits, period labels, and latest 20 points on dashboard', function () {
    $service = app(ProductionService::class);
    $created = [];

    for ($i = 0; $i < 22; $i++) {
        $month = (int) floor($i / 4) + 1;
        $week = ($i % 4) + 1;
        $created[] = $service->recordInspection([
            'production_batch_id' => $this->batch->id,
            'inspector_id' => $this->qc->id,
            'inspection_time' => sprintf('2026-%02d-%02d 09:00:00', $month, ($week - 1) * 7 + 1),
            'inspection_year' => 2026,
            'inspection_month' => $month,
            'inspection_week' => $week,
            'inspection_stage' => InspectionStage::InProcess->value,
            'sample_size_inspected' => 1000 + ($i * 100),
            'defective_units_qty' => 5 + ($i % 3),
        ]);
    }

    $dashboardResponse = $this->actingAs($this->admin)->get(route('dashboard'));
    $dashboardResponse->assertOk()
        ->assertSee("label: 'P'", false)
        ->assertSee("stepped: 'middle'", false)
        ->assertSee('P:')
        ->assertSee('CL:')
        ->assertSee('UCL:')
        ->assertSee('LCL:')
        ->assertDontSee('Defect Rate (%)');

    $dashboardSpc = $dashboardResponse->viewData('spcData');
    expect($dashboardSpc['points'])->toHaveCount(20);
    expect($dashboardSpc['points'][0]['id'])->toBe($created[2]->id);
    expect($dashboardSpc['points'][0]['period_label'])->toBe('Jan 2026 (M3)');
    expect($dashboardSpc['points'][19]['id'])->toBe($created[21]->id);

    $analyticsResponse = $this->actingAs($this->admin)->get(route('admin.analytics.index'));
    $analyticsResponse->assertOk()
        ->assertSee("label: 'P'", false)
        ->assertSee("stepped: 'middle'", false)
        ->assertSee('P:')
        ->assertSee('CL:')
        ->assertSee('UCL:')
        ->assertSee('LCL:')
        ->assertDontSee('Defect Rate (%)');

    $analyticsSpc = $analyticsResponse->viewData('spc');
    expect($analyticsSpc['points'])->toHaveCount(22);
    expect($analyticsSpc['points'][0]['period_label'])->toBe('Jan 2026 (M1)');
});
